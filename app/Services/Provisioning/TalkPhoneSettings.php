<?php

namespace App\Services\Provisioning;

use App\Models\DefaultSettings;
use App\Models\Domain;
use App\Models\DomainSettings;
use App\Models\MobileAppUsers;
use App\Models\TalkPhoneSoftkeyTemplate;
use App\Models\TalkPhoneSoftkeyTemplateKey;
use Illuminate\Support\Facades\DB;

/**
 * Resolves TalkPhone account options.
 *
 * Device settings win, then domain settings named talkphone_*, then the
 * selected PBX profile. Profiles start from the built-in values and can be
 * replaced from the Mobile Apps PBX type settings.
 * An explicit empty voicemail number is kept so the phone can hide the button.
 */
class TalkPhoneSettings
{
    public const DEFAULT_PBX_TYPE = 'cloudplay_talk';

    public const DEFAULT_CODECS = ['opus', 'G722', 'PCMU', 'PCMA'];

    public const DEFAULT_VIDEO_CODECS = ['VP8', 'H264'];

    /**
     * Softkey types understood by TalkPhone. Older aliases are normalized in
     * self::normalizeSoftkeys().
     */
    public const SOFTKEY_TYPES = [
        'dial',
        'blf',
        'park',
        'feature',
        'voicemail',
        'dnd',
        'redial',
        'hold',
        'transfer',
        'mute',
        'hangup',
        'dtmf',
    ];

    /** Types that may leave the value blank; the phone runs the action itself. */
    public const SOFTKEY_VALUE_OPTIONAL_TYPES = [
        'voicemail',
        'dnd',
        'redial',
        'hold',
        'mute',
        'hangup',
    ];

    /** Default labels for value-optional action keys. */
    public const SOFTKEY_ACTION_LABELS = [
        'voicemail' => 'Voicemail',
        'dnd' => 'DND',
        'redial' => 'Redial',
        'hold' => 'Hold',
        'mute' => 'Mute',
        'hangup' => 'Hang up',
    ];

    private static ?array $profileCache = null;

    public const DEVICE_KEYS = [
        'pbx_type',
        'server',
        'transport',
        'port',
        'ws_path',
        'media_transport',
        'voicemail_number',
        'dnd_mode',
        'dnd_on',
        'dnd_off',
        'codecs',
        'video_codecs',
        'allow_bad_certificate',
        'register_expires',
        'softkeys',
        'softkey_template_uuid',
        'park_code_prefix',
        'park_blf_prefix',
    ];

    private const CODEC_ALIASES = [
        'opus' => 'opus',
        'g722' => 'G722',
        'g.722' => 'G722',
        'pcmu' => 'PCMU',
        'g711u' => 'PCMU',
        'g.711u' => 'PCMU',
        'pcma' => 'PCMA',
        'g711a' => 'PCMA',
        'g.711a' => 'PCMA',
        'ilbc' => 'iLBC',
    ];

    private const VIDEO_CODEC_ALIASES = [
        'vp8' => 'VP8',
        'vp9' => 'VP9',
        'h264' => 'H264',
        'h.264' => 'H264',
        'av1' => 'AV1',
    ];

    /**
     * @param  array<string, mixed>  $device  enabled device setting subcategory => value
     * @param  array<string, mixed>  $domain  domain setting subcategory => value
     * @return array{
     *     pbxType: string,
     *     transport: string,
     *     port: int,
     *     wsPath: string,
     *     mediaTransport: string,
     *     voicemailNumber: string,
     *     dndMode: string,
     *     dndOn: string,
     *     dndOff: string,
     *     codecs: list<string>,
     *     videoCodecs: list<string>,
     *     allowBadCertificate: bool,
     *     registerExpires: int,
     *     softkeys: list<array{label: string, value: string, type: string}>
     * }
     */
    public static function resolve(array $device, array $domain, ?string $domainUuid = null, ?callable $templateLookup = null): array
    {
        $pbxType = self::pbxType(self::pick($device, 'pbx_type', $domain));
        $profile = self::profile($pbxType);
        $scoped = self::overridesForType($pbxType, $domain);
        $transport = self::transport(self::pick($device, 'transport', $scoped), $profile['transport']);
        $port = self::port(self::pick($device, 'port', $scoped), $transport, $profile);
        $wsPath = self::wsPath(self::pick($device, 'ws_path', $scoped), $profile['ws_path']);
        $media = self::mediaTransport(self::pick($device, 'media_transport', $scoped), $profile['media_transport']);
        $voicemail = self::pick($device, 'voicemail_number', $scoped);
        $dndMode = self::dndMode(self::pick($device, 'dnd_mode', $scoped), $profile['dnd_mode']);
        $dndOn = self::featureCode(self::pick($device, 'dnd_on', $scoped), $profile['dnd_on']);
        $dndOff = self::featureCode(self::pick($device, 'dnd_off', $scoped), $profile['dnd_off']);
        $codecs = self::codecs(self::pick($device, 'codecs', $scoped), self::codecList($profile['codecs']));
        $videoCodecs = self::videoCodecs(self::pick($device, 'video_codecs', $scoped), self::codecList($profile['video_codecs']));
        $allowBad = self::pick($device, 'allow_bad_certificate', $scoped);
        $expires = self::pick($device, 'register_expires', $scoped);
        $server = self::pick($device, 'server', $scoped);
        $softkeys = self::resolveSoftkeys($device, $scoped, $profile, $domainUuid, $templateLookup);
        $parkDial = self::pick($device, 'park_code_prefix', $scoped);
        $parkBlf = self::pick($device, 'park_blf_prefix', $scoped);

        return [
            'pbxType' => $pbxType,
            'server' => $server['set']
                ? self::cleanServer((string) $server['value'])
                : self::cleanServer((string) ($profile['server'] ?? '')),
            'transport' => $transport,
            'port' => $port,
            'wsPath' => $wsPath,
            'mediaTransport' => $media,
            'voicemailNumber' => $voicemail['set'] ? trim((string) $voicemail['value']) : $profile['voicemail_number'],
            'dndMode' => $dndMode,
            'dndOn' => $dndOn,
            'dndOff' => $dndOff,
            'codecs' => $codecs,
            'videoCodecs' => $videoCodecs,
            'allowBadCertificate' => $allowBad['set'] ? self::truthy($allowBad['value']) : self::truthy($profile['allow_bad_certificate']),
            'registerExpires' => self::expires($expires, (int) $profile['register_expires']),
            'softkeys' => $softkeys,
            'parkDialPrefix' => $parkDial['set'] ? trim((string) $parkDial['value']) : (string) ($profile['park_code_prefix'] ?? ''),
            'parkBlfPrefix' => $parkBlf['set'] ? trim((string) $parkBlf['value']) : (string) ($profile['park_blf_prefix'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $device
     * @param  array<string, mixed>  $scoped
     * @param  array<string, string>  $profile
     * @return list<array{label: string, value: string, type: string}>
     */
    private static function resolveSoftkeys(
        array $device,
        array $scoped,
        array $profile,
        ?string $domainUuid,
        ?callable $templateLookup
    ): array {
        $deviceTemplate = self::pickDevice($device, 'softkey_template_uuid');
        if ($deviceTemplate['set']) {
            $keys = self::lookupTemplateKeys((string) $deviceTemplate['value'], $domainUuid, $templateLookup);
            if ($keys !== null) {
                return $keys;
            }
        }
        $deviceRaw = self::pickDevice($device, 'softkeys');
        if ($deviceRaw['set']) {
            return self::softkeys($deviceRaw);
        }
        $domainTemplate = self::pickDomain($scoped, 'softkey_template_uuid');
        if ($domainTemplate['set']) {
            $keys = self::lookupTemplateKeys((string) $domainTemplate['value'], $domainUuid, $templateLookup);
            if ($keys !== null) {
                return $keys;
            }
        }
        $domainRaw = self::pickDomain($scoped, 'softkeys');
        if ($domainRaw['set']) {
            return self::softkeys($domainRaw);
        }

        return self::softkeys(['set' => true, 'value' => $profile['softkeys'] ?? '[]']);
    }

    /**
     * @return list<array{label: string, value: string, type: string}>|null
     */
    private static function lookupTemplateKeys(string $uuid, ?string $domainUuid, ?callable $templateLookup = null): ?array
    {
        $uuid = trim($uuid);
        if ($uuid === '') {
            return null;
        }
        if ($templateLookup !== null) {
            $keys = $templateLookup($uuid);
            if (is_array($keys)) {
                return self::normalizeSoftkeyList($keys);
            }

            return null;
        }

        return self::templateKeys($uuid, $domainUuid);
    }

    /**
     * Enabled template keys for a tenant, or null when the template is missing.
     *
     * @return list<array{label: string, value: string, type: string}>|null
     */
    public static function templateKeys(string $uuid, ?string $domainUuid): ?array
    {
        $uuid = trim($uuid);
        $domainUuid = trim((string) $domainUuid);
        if ($uuid === '' || $domainUuid === '') {
            return null;
        }
        if (! function_exists('app') || ! app()->bound('db')) {
            return null;
        }

        try {
            $template = TalkPhoneSoftkeyTemplate::query()
                ->where('talkphone_softkey_template_uuid', $uuid)
                ->where('domain_uuid', $domainUuid)
                ->where('enabled', 'true')
                ->first();
            if (! $template) {
                return null;
            }
            $rows = TalkPhoneSoftkeyTemplateKey::query()
                ->where('talkphone_softkey_template_uuid', $uuid)
                ->orderBy('key_index')
                ->get(['key_label', 'key_value', 'key_type']);
            $raw = [];
            foreach ($rows as $row) {
                $raw[] = [
                    'label' => $row->key_label,
                    'value' => $row->key_value,
                    'type' => $row->key_type,
                ];
            }

            return self::normalizeSoftkeyList($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $settings  resolved options from self::resolve()
     * @return array<string, mixed>
     */
    public static function payload(
        string $displayName,
        string $sipUri,
        string $password,
        string $server,
        string $mac,
        array $settings
    ): array {
        return [
            'v' => 1,
            'app' => 'talkphone',
            'displayName' => $displayName,
            'sipUri' => $sipUri,
            'password' => $password,
            'server' => $server,
            'mac' => $mac,
            'port' => $settings['port'],
            'transport' => $settings['transport'],
            'wsPath' => $settings['wsPath'],
            'mediaTransport' => $settings['mediaTransport'],
            'pbxType' => self::phonePbxType($settings['pbxType']),
            'voicemailNumber' => $settings['voicemailNumber'],
            'dndMode' => $settings['dndMode'],
            'dndOn' => $settings['dndOn'],
            'dndOff' => $settings['dndOff'],
            'codecs' => $settings['codecs'],
            'videoCodecs' => $settings['videoCodecs'],
            'allowBadCertificate' => $settings['allowBadCertificate'],
            'registerExpires' => $settings['registerExpires'],
            'softkeys' => $settings['softkeys'],
            'parkDialPrefix' => $settings['parkDialPrefix'] ?? '',
            'parkBlfPrefix' => $settings['parkBlfPrefix'] ?? '',
        ];
    }

    /**
     * A tenant server replaces the tenant address. A blank override keeps the tenant address.
     */
    public static function serverForPayload(string $override, string $domainName): string
    {
        $override = self::cleanServer($override);

        return $override !== '' ? $override : trim($domainName);
    }

    private static function cleanServer(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('#^[a-z][a-z0-9+.-]*://#i', '', $value) ?? $value;
        $slash = strpos($value, '/');
        if ($slash !== false) {
            $value = substr($value, 0, $slash);
        }
        $value = trim($value, " \t");
        if (preg_match('/^\[([^\]]+)\](?::\d+)?$/', $value, $match)) {
            return $match[1];
        }
        if (preg_match('/^([^:\s]+):\d+$/', $value, $match)) {
            return $match[1];
        }

        return $value;
    }

    /**
     * @param  iterable<int, object>  $rows
     * @return array<string, mixed>
     */
    public static function mapDeviceSettings(iterable $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            $enabled = $row->device_setting_enabled ?? 'true';
            if (is_string($enabled) && ! in_array(strtolower($enabled), ['true', '1'], true)) {
                continue;
            }
            if ($enabled === false || $enabled === 0) {
                continue;
            }
            $key = strtolower(trim((string) ($row->device_setting_subcategory ?? '')));
            if ($key === '') {
                continue;
            }
            $map[$key] = $row->device_setting_value;
        }

        return $map;
    }

    /**
     * @return array{set: bool, value: mixed}
     */
    private static function pick(array $device, string $key, array $domain): array
    {
        $own = self::pickDevice($device, $key);
        if ($own['set']) {
            return $own;
        }

        return self::pickDomain($domain, $key);
    }

    /**
     * @return array{set: bool, value: mixed}
     */
    private static function pickDevice(array $device, string $key): array
    {
        foreach ([$key, 'talkphone_'.$key] as $candidate) {
            if (! array_key_exists($candidate, $device)) {
                continue;
            }
            if ($key !== 'voicemail_number' && self::blank($device[$candidate])) {
                continue;
            }

            return ['set' => true, 'value' => $device[$candidate]];
        }

        return ['set' => false, 'value' => null];
    }

    /**
     * @return array{set: bool, value: mixed}
     */
    private static function pickDomain(array $domain, string $key): array
    {
        $prefixed = 'talkphone_'.$key;
        if (array_key_exists($prefixed, $domain) && ($key === 'voicemail_number' || ! self::blank($domain[$prefixed]))) {
            return ['set' => true, 'value' => $domain[$prefixed]];
        }

        return ['set' => false, 'value' => null];
    }

    private static function blank(mixed $value): bool
    {
        if (is_array($value)) {
            return $value === [];
        }

        return trim((string) $value) === '';
    }

    /**
     * PBX profiles used when a TalkPhone field is blank.
     * Built-in values are replaced by the Mobile Apps PBX type settings.
     *
     * @return array<string, array<string, string>>
     */
    public static function profiles(): array
    {
        return self::$profileCache ??= self::profilesWith(self::storedProfileOverrides());
    }

    public static function flushProfiles(): void
    {
        self::$profileCache = null;
    }

    /**
     * @param  array<string, array<string, mixed>>  $stored
     * @return array<string, array<string, string>>
     */
    public static function profilesWith(array $stored): array
    {
        $profiles = self::builtinProfiles();
        foreach ($stored as $type => $values) {
            if (! isset($profiles[$type]) || ! is_array($values)) {
                continue;
            }
            $label = $profiles[$type]['label'];
            $profiles[$type] = array_merge($profiles[$type], self::normalizeProfile($values, $profiles[$type]));
            $profiles[$type]['label'] = $label;
        }

        return $profiles;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, string>  $fallback
     * @return array<string, string>
     */
    public static function normalizeProfile(array $input, array $fallback): array
    {
        $transport = strtoupper(trim((string) ($input['transport'] ?? '')));
        if (! in_array($transport, ['WSS', 'WS', 'TLS', 'TCP', 'UDP'], true)) {
            $transport = strtoupper($fallback['transport']);
        }
        $media = strtoupper(trim((string) ($input['media_transport'] ?? '')));
        if (! in_array($media, ['SRTP', 'RTP'], true)) {
            $media = strtoupper($fallback['media_transport']) === 'RTP' ? 'RTP' : 'SRTP';
        }
        $dnd = self::normalizeDndMode((string) ($input['dnd_mode'] ?? ''), (string) $fallback['dnd_mode']);
        $port = trim((string) ($input['port'] ?? ''));
        if (! ctype_digit($port) || (int) $port < 1 || (int) $port > 65535) {
            $port = $fallback['port'];
        }
        $expires = trim((string) ($input['register_expires'] ?? ''));
        if (! ctype_digit($expires) || (int) $expires < 60 || (int) $expires > 86400) {
            $expires = $fallback['register_expires'];
        }
        $codecs = self::codecs(
            ['set' => array_key_exists('codecs', $input), 'value' => $input['codecs'] ?? ''],
            self::codecList($fallback['codecs'])
        );
        $videoInput = strtolower(trim((string) ($input['video_codecs'] ?? '')));
        if (in_array($videoInput, ['none', 'off', 'false'], true)) {
            $video = 'none';
        } else {
            $videoList = self::videoCodecs(
                ['set' => array_key_exists('video_codecs', $input), 'value' => $input['video_codecs'] ?? ''],
                self::codecList($fallback['video_codecs'])
            );
            $video = implode(',', $videoList);
        }

        $softkeyTemplate = trim((string) ($input['softkey_template_uuid'] ?? ''));

        return [
            'transport' => $transport,
            'port' => $port,
            'ws_path' => self::wsPath(
                ['set' => array_key_exists('ws_path', $input), 'value' => $input['ws_path'] ?? ''],
                $fallback['ws_path']
            ),
            'media_transport' => $media,
            'voicemail_number' => self::featureCode(
                ['set' => array_key_exists('voicemail_number', $input), 'value' => $input['voicemail_number'] ?? ''],
                $fallback['voicemail_number']
            ),
            'dnd_mode' => $dnd,
            'dnd_on' => self::featureCode(
                ['set' => array_key_exists('dnd_on', $input), 'value' => $input['dnd_on'] ?? ''],
                $fallback['dnd_on']
            ),
            'dnd_off' => self::featureCode(
                ['set' => array_key_exists('dnd_off', $input), 'value' => $input['dnd_off'] ?? ''],
                $fallback['dnd_off']
            ),
            'codecs' => implode(',', $codecs),
            'video_codecs' => $video,
            'allow_bad_certificate' => self::truthy($input['allow_bad_certificate'] ?? $fallback['allow_bad_certificate']) ? 'true' : 'false',
            'register_expires' => $expires,
            'softkeys' => $softkeyTemplate !== ''
                ? '[]'
                : self::encodeSoftkeys(self::softkeys([
                    'set' => true,
                    'value' => array_key_exists('softkeys', $input)
                        ? $input['softkeys']
                        : ($fallback['softkeys'] ?? '[]'),
                ])),
            'softkey_template_uuid' => $softkeyTemplate,
            'park_code_prefix' => array_key_exists('park_code_prefix', $input)
                ? mb_substr(trim((string) $input['park_code_prefix']), 0, 10)
                : (string) ($fallback['park_code_prefix'] ?? ''),
            'park_blf_prefix' => array_key_exists('park_blf_prefix', $input)
                ? mb_substr(trim((string) $input['park_blf_prefix']), 0, 20)
                : (string) ($fallback['park_blf_prefix'] ?? ''),
            'server' => self::cleanServer(array_key_exists('server', $input)
                ? (string) $input['server']
                : (string) ($fallback['server'] ?? '')),
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function saveProfile(string $type, array $input): bool
    {
        $builtin = self::builtinProfiles();
        if (! isset($builtin[$type])) {
            return false;
        }
        $normalized = self::normalizeProfile($input, $builtin[$type]);
        DefaultSettings::query()->updateOrCreate(
            [
                'default_setting_category' => 'mobile_apps',
                'default_setting_subcategory' => 'talkphone_pbx_'.$type,
            ],
            [
                'default_setting_name' => 'text',
                'default_setting_value' => json_encode($normalized, JSON_UNESCAPED_SLASHES),
                'default_setting_enabled' => 'true',
                'default_setting_description' => $builtin[$type]['label'].' TalkPhone defaults',
            ]
        );
        self::flushProfiles();

        return true;
    }

    /**
     * @return array<string, array<string, string>>
     */
    public static function builtinProfiles(): array
    {
        $cloudplay = [
            'label' => 'CloudPLAY Talk',
            'transport' => 'WSS',
            'port' => '7443',
            'server' => '',
            'ws_path' => '',
            'media_transport' => 'SRTP',
            'voicemail_number' => '*97',
            'dnd_mode' => 'server',
            'dnd_on' => '*78',
            'dnd_off' => '*79',
            'codecs' => implode(',', self::DEFAULT_CODECS),
            'video_codecs' => implode(',', self::DEFAULT_VIDEO_CODECS),
            'codec_choices' => 'opus,G722,PCMU,PCMA,iLBC',
            'video_codec_choices' => 'VP8,VP9,H264,AV1',
            'allow_bad_certificate' => 'false',
            'register_expires' => '600',
            'softkeys' => '[]',
            'softkey_template_uuid' => '',
            'park_code_prefix' => '*',
            'park_blf_prefix' => 'park+*',
        ];

        return [
            self::DEFAULT_PBX_TYPE => $cloudplay,
            'mitel_mx_one' => array_merge($cloudplay, [
                'label' => 'Mitel MiVoice MX-ONE',
                'park_code_prefix' => '',
                'park_blf_prefix' => '',
                'transport' => 'UDP',
                'port' => '5060',
                'media_transport' => 'RTP',
                'dnd_mode' => 'serverCode',
                'dnd_on' => '*27#',
                'dnd_off' => '#27#',
                'voicemail_number' => '',
                'codecs' => 'PCMU,PCMA,G722',
                'video_codecs' => 'H264',
                'codec_choices' => 'PCMU,PCMA,G722,opus',
                'video_codec_choices' => 'H264',
            ]),
            'mitel_mivoice_business' => array_merge($cloudplay, [
                'label' => 'Mitel MiVoice Business',
                'park_code_prefix' => '',
                'park_blf_prefix' => '',
                'transport' => 'UDP',
                'port' => '5060',
                'media_transport' => 'RTP',
                'dnd_mode' => 'serverCode',
                'dnd_on' => '*5',
                'dnd_off' => '#5',
                'voicemail_number' => '',
                'codecs' => 'PCMU,PCMA,G722',
                'video_codecs' => 'H264',
                'codec_choices' => 'PCMU,PCMA,G722,opus',
                'video_codec_choices' => 'H264',
            ]),
            'other_sip' => array_merge($cloudplay, [
                'label' => 'Other SIP Server',
                'park_code_prefix' => '',
                'park_blf_prefix' => '',
                'dnd_mode' => 'local',
            ]),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private static function storedProfileOverrides(): array
    {
        if (! function_exists('app') || ! app()->bound('db')) {
            return [];
        }

        try {
            $rows = DefaultSettings::query()
                ->where('default_setting_category', 'mobile_apps')
                ->where('default_setting_subcategory', 'like', 'talkphone_pbx_%')
                ->get(['default_setting_subcategory', 'default_setting_value', 'default_setting_enabled']);
        } catch (\Throwable) {
            return [];
        }

        $stored = [];
        foreach ($rows as $row) {
            $enabled = strtolower(trim((string) $row->default_setting_enabled));
            if (! in_array($enabled, ['true', '1', 't', 'yes', 'on'], true)) {
                continue;
            }
            $type = substr((string) $row->default_setting_subcategory, strlen('talkphone_pbx_'));
            $decoded = json_decode((string) $row->default_setting_value, true);
            if (! is_array($decoded)) {
                continue;
            }
            $stored[$type] = $decoded;
        }

        return $stored;
    }

    /**
     * @return array<string, string>
     */
    public static function profile(string $type): array
    {
        $profiles = self::profiles();

        return $profiles[$type] ?? $profiles[self::DEFAULT_PBX_TYPE];
    }

    /**
     * Global PBX values with this tenant's own values for each type layered on top.
     *
     * @param  array<string, mixed>  $domain
     * @return array<string, array<string, string>>
     */
    public static function effectiveProfiles(array $domain): array
    {
        $profiles = self::profiles();
        foreach (array_keys($profiles) as $type) {
            $overrides = self::overrideValues($type, $domain);
            if ($overrides === []) {
                continue;
            }
            $label = $profiles[$type]['label'];
            $profiles[$type] = array_merge($profiles[$type], self::normalizeProfile($overrides, $profiles[$type]));
            $profiles[$type]['label'] = $label;
        }

        return $profiles;
    }

    /**
     * @param  array<string, mixed>  $input
     */
    public static function saveDomainProfile(string $domainUuid, string $type, array $input): bool
    {
        if (! isset(self::builtinProfiles()[$type])) {
            return false;
        }
        $global = self::profile($type);
        $normalized = self::normalizeProfile($input, $global);
        $diff = [];
        foreach ($normalized as $key => $value) {
            if ((string) ($global[$key] ?? '') !== (string) $value) {
                $diff[$key] = $value;
            }
        }
        $match = [
            'domain_uuid' => $domainUuid,
            'domain_setting_category' => 'mobile_apps',
            'domain_setting_subcategory' => 'talkphone_profile_'.$type,
        ];
        if ($diff === []) {
            DomainSettings::query()->where($match)->delete();

            return true;
        }
        DomainSettings::query()->updateOrCreate($match, [
            'domain_setting_name' => 'text',
            'domain_setting_value' => json_encode($diff, JSON_UNESCAPED_SLASHES),
            'domain_setting_enabled' => 'true',
            'domain_setting_description' => $global['label'].' TalkPhone values',
        ]);

        return true;
    }

    /**
     * Checked fields from a TalkPhone form. Only these are copied onto tenants or extensions.
     *
     * @param  array<string, mixed>  $input
     * @return list<string>
     */
    public static function pushKeys(array $input): array
    {
        $push = $input['push'] ?? [];
        if (! is_array($push)) {
            return [];
        }
        $keys = [];
        foreach (self::DEVICE_KEYS as $key) {
            if (self::truthy($push[$key] ?? false)) {
                $keys[] = $key;
            }
        }

        return $keys;
    }

    /**
     * The PBX type an extension uses when it has not saved one of its own.
     *
     * @param  array<string, mixed>  $settings
     */
    public static function effectiveExtensionType(array $settings, string $tenantType): string
    {
        $own = strtolower(trim((string) ($settings['pbx_type'] ?? '')));
        if (array_key_exists($own, self::builtinProfiles())) {
            return $own;
        }

        return self::knownType($tenantType);
    }

    /**
     * @param  array<string, mixed>  $settings
     */
    public static function extensionReceivesPush(array $settings, string $type, string $tenantType, bool $pushType): bool
    {
        if ($pushType) {
            return true;
        }

        return self::effectiveExtensionType($settings, $tenantType) === $type;
    }

    /**
     * Copy pushed values onto one extension. A blank voicemail is stored so the
     * phone hides that button. Other blank values are removed so the extension
     * inherits the parent value.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, mixed>  $values
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    /**
     * Fields whose tenant value changed and were not ticked. Extensions that do
     * not already have their own value keep the previous one.
     *
     * @param  array<string, mixed>  $oldProfile
     * @param  array<string, mixed>  $newProfile
     * @param  list<string>  $pushKeys
     * @return array<string, string>
     */
    public static function fieldsToHold(array $oldProfile, array $newProfile, array $pushKeys): array
    {
        $hold = [];
        foreach (self::DEVICE_KEYS as $key) {
            if ($key === 'pbx_type' || in_array($key, $pushKeys, true)) {
                continue;
            }
            $oldValue = trim((string) ($oldProfile[$key] ?? ''));
            $newValue = trim((string) ($newProfile[$key] ?? ''));
            if ($oldValue === $newValue) {
                continue;
            }
            if ($oldValue === '' && $key !== 'voicemail_number') {
                continue;
            }
            $hold[$key] = $oldValue;
        }

        return $hold;
    }

    /**
     * Fill only missing extension fields. A value the extension already saved stays.
     *
     * @param  array<string, mixed>  $settings
     * @param  array<string, string>  $hold
     * @return array<string, mixed>
     */
    public static function applyHeldSettings(array $settings, array $hold): array
    {
        foreach ($hold as $key => $value) {
            if (! in_array($key, self::DEVICE_KEYS, true) || array_key_exists($key, $settings)) {
                continue;
            }
            $settings[$key] = $value;
        }

        return $settings;
    }

    /**
     * Keep the current extension values for fields that were not ticked.
     *
     * @param  array<string, string>  $hold
     */
    public static function holdExtensionSettings(string $domainUuid, ?string $type, string $tenantType, array $hold): void
    {
        if ($hold === []) {
            return;
        }
        MobileAppUsers::query()
            ->where('domain_uuid', $domainUuid)
            ->where('provider', 'talkphone')
            ->orderBy('mobile_app_user_uuid')
            ->chunkById(200, function ($users) use ($hold, $type, $tenantType) {
                foreach ($users as $user) {
                    $current = is_array($user->settings) ? $user->settings : [];
                    if ($type !== null && ! self::extensionReceivesPush($current, $type, $tenantType, false)) {
                        continue;
                    }
                    $next = self::applyHeldSettings($current, $hold);
                    if ($next == $current) {
                        continue;
                    }
                    $user->settings = $next;
                    $user->save();
                }
            }, 'mobile_app_user_uuid');
    }

    public static function applyPushedSettings(array $settings, array $values, array $keys): array
    {
        $template = null;
        foreach ($keys as $key) {
            if (! in_array($key, self::DEVICE_KEYS, true)) {
                continue;
            }
            $value = trim((string) ($values[$key] ?? ''));
            if ($key !== 'voicemail_number' && $value === '') {
                unset($settings[$key]);
                if ($key === 'softkey_template_uuid') {
                    $template = '';
                }

                continue;
            }
            $settings[$key] = $value;
            if ($key === 'softkey_template_uuid') {
                $template = $value;
            }
        }
        if ($template !== null) {
            if ($template !== '') {
                unset($settings['softkeys']);
            } elseif (! in_array('softkeys', $keys, true)) {
                unset($settings['softkeys']);
            }
        } elseif (in_array('softkeys', $keys, true)) {
            unset($settings['softkey_template_uuid']);
        }

        return $settings;
    }

    /**
     * Copy selected fields from a saved PBX type onto every tenant, then onto
     * that tenant's TalkPhone extensions.
     *
     * @param  array<string, mixed>  $input
     * @param  list<string>  $keys
     * @return array{tenants: int, extensions: int}
     */
    public static function pushToTenants(string $type, array $input, array $keys): array
    {
        if ($keys === [] || ! isset(self::builtinProfiles()[$type])) {
            return ['tenants' => 0, 'extensions' => 0];
        }
        $tenants = 0;
        $extensions = 0;
        foreach (Domain::query()->pluck('domain_uuid') as $domainUuid) {
            $domainUuid = (string) $domainUuid;
            self::applyPushToDomainProfile($domainUuid, $type, $input, $keys);
            $tenants++;
            $extensions += self::pushToExtensions($domainUuid, $type, $input, $keys);
        }

        return ['tenants' => $tenants, 'extensions' => $extensions];
    }

    /**
     * Copy selected fields onto TalkPhone extensions in one tenant.
     *
     * @param  array<string, mixed>  $input
     * @param  list<string>  $keys
     */
    public static function pushToExtensions(string $domainUuid, string $type, array $input, array $keys): int
    {
        if ($keys === [] || ! isset(self::builtinProfiles()[$type])) {
            return 0;
        }
        $normalized = self::normalizeProfile($input, self::profile($type));
        $values = [];
        foreach ($keys as $key) {
            $values[$key] = $key === 'pbx_type' ? $type : (string) ($normalized[$key] ?? '');
        }
        $pushType = in_array('pbx_type', $keys, true);
        $stored = self::domainSettingMap($domainUuid);
        $tenantType = self::knownType((string) ($stored['talkphone_pbx_type'] ?? ''));
        $updated = 0;
        MobileAppUsers::query()
            ->where('domain_uuid', $domainUuid)
            ->where('provider', 'talkphone')
            ->orderBy('mobile_app_user_uuid')
            ->chunkById(200, function ($users) use (&$updated, $values, $keys, $type, $tenantType, $pushType) {
                foreach ($users as $user) {
                    $current = is_array($user->settings) ? $user->settings : [];
                    if (! self::extensionReceivesPush($current, $type, $tenantType, $pushType)) {
                        continue;
                    }
                    $next = self::applyPushedSettings($current, $values, $keys);
                    if ($next == $current) {
                        continue;
                    }
                    $user->settings = $next;
                    $user->save();
                    $updated++;
                }
            }, 'mobile_app_user_uuid');

        return $updated;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  list<string>  $keys
     */
    private static function applyPushToDomainProfile(string $domainUuid, string $type, array $input, array $keys): void
    {
        $stored = self::domainSettingMap($domainUuid);
        if (in_array('pbx_type', $keys, true)) {
            DomainSettings::query()->updateOrCreate(
                [
                    'domain_uuid' => $domainUuid,
                    'domain_setting_category' => 'mobile_apps',
                    'domain_setting_subcategory' => 'talkphone_pbx_type',
                ],
                [
                    'domain_setting_name' => 'text',
                    'domain_setting_value' => $type,
                    'domain_setting_enabled' => 'true',
                    'domain_setting_description' => 'TalkPhone default PBX type',
                ]
            );
            $stored['talkphone_pbx_type'] = $type;
        }
        $effective = self::effectiveProfiles($stored)[$type];
        $normalized = self::normalizeProfile($input, self::profile($type));
        foreach ($keys as $key) {
            if ($key === 'pbx_type' || ! array_key_exists($key, $normalized)) {
                continue;
            }
            $effective[$key] = $normalized[$key];
        }
        self::saveDomainProfile($domainUuid, $type, $effective);
        $defaultType = self::knownType((string) ($stored['talkphone_pbx_type'] ?? ''));
        if ($defaultType !== $type) {
            return;
        }
        foreach ($keys as $key) {
            if ($key === 'pbx_type') {
                continue;
            }
            DomainSettings::query()->where([
                'domain_uuid' => $domainUuid,
                'domain_setting_category' => 'mobile_apps',
                'domain_setting_subcategory' => 'talkphone_'.$key,
            ])->delete();
        }
    }

    private static function knownType(string $type): string
    {
        $type = strtolower(trim($type));

        return array_key_exists($type, self::builtinProfiles()) ? $type : self::DEFAULT_PBX_TYPE;
    }

    /**
     * @return array<string, mixed>
     */
    public static function domainSettingMap(string $domainUuid): array
    {
        $names = array_map(fn (string $key) => 'talkphone_'.$key, self::DEVICE_KEYS);
        foreach (array_keys(self::builtinProfiles()) as $type) {
            $names[] = 'talkphone_profile_'.$type;
        }
        $rows = DomainSettings::query()
            ->where('domain_uuid', $domainUuid)
            ->where('domain_setting_category', 'mobile_apps')
            ->whereIn('domain_setting_subcategory', $names)
            ->get(['domain_setting_subcategory', 'domain_setting_value', 'domain_setting_enabled']);
        $map = [];
        foreach ($rows as $row) {
            $enabled = strtolower(trim((string) $row->domain_setting_enabled));
            if (! in_array($enabled, ['true', '1', 't', 'yes', 'on'], true)) {
                continue;
            }
            $map[(string) $row->domain_setting_subcategory] = $row->domain_setting_value;
        }

        return $map;
    }

    /**
     * Field overrides for one PBX type. A saved set for that type stays on that
     * type. Older single-set tenant values apply only to the tenant's selected type.
     *
     * @param  array<string, mixed>  $domain
     * @return array<string, mixed>
     */
    private static function overridesForType(string $type, array $domain): array
    {
        $scoped = [];
        foreach (self::overrideValues($type, $domain) as $key => $value) {
            if (! in_array($key, self::DEVICE_KEYS, true) || $key === 'pbx_type') {
                continue;
            }
            $scoped['talkphone_'.$key] = $value;
        }

        return $scoped;
    }

    /**
     * @param  array<string, mixed>  $domain
     * @return array<string, mixed>
     */
    private static function overrideValues(string $type, array $domain): array
    {
        $stored = $domain['talkphone_profile_'.$type] ?? null;
        if (is_string($stored)) {
            $decoded = json_decode($stored, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        if (is_array($stored)) {
            return $stored;
        }
        $defaultType = self::pbxType([
            'set' => array_key_exists('talkphone_pbx_type', $domain),
            'value' => $domain['talkphone_pbx_type'] ?? '',
        ]);
        if ($type !== $defaultType) {
            return [];
        }
        $legacy = [];
        foreach (self::DEVICE_KEYS as $key) {
            if ($key === 'pbx_type') {
                continue;
            }
            $name = 'talkphone_'.$key;
            if (array_key_exists($name, $domain) && ($key === 'voicemail_number' || ! self::blank($domain[$name]))) {
                $legacy[$key] = $domain[$name];
            }
        }

        return $legacy;
    }

    private static function pbxType(array $picked): string
    {
        $value = strtolower(trim((string) ($picked['value'] ?? '')));

        return array_key_exists($value, self::profiles()) ? $value : self::DEFAULT_PBX_TYPE;
    }


    /**
     * Ids stored by the TalkPhone app. Server settings keep their own ids.
     */
    public static function phonePbxType(string $type): string
    {
        return match ($type) {
            'mitel_mx_one', 'mitel_mxone' => 'mitel_mxone',
            'mitel_mivoice_business', 'mitel_mivb' => 'mitel_mivb',
            'other_sip', 'other' => 'other',
            default => 'talk',
        };
    }


    /**
     * @return list<string>
     */
    private static function codecList(string $value): array
    {
        $parts = preg_split('/\s*,\s*/', trim($value)) ?: [];

        return array_values(array_filter($parts, fn (string $part) => $part !== ''));
    }

    private static function transport(array $picked, string $fallback): string
    {
        $value = strtoupper(trim((string) ($picked['value'] ?? '')));

        return in_array($value, ['WSS', 'WS', 'TLS', 'TCP', 'UDP'], true) ? $value : strtoupper($fallback);
    }

    /**
     * @param  array<string, string>  $profile
     */
    private static function port(array $picked, string $transport, array $profile): int
    {
        if ($picked['set'] && is_numeric($picked['value'])) {
            $port = (int) $picked['value'];
            if ($port >= 1 && $port <= 65535) {
                return $port;
            }
        }

        if (strtoupper($transport) === strtoupper($profile['transport']) && is_numeric($profile['port'])) {
            return (int) $profile['port'];
        }

        return match ($transport) {
            'WS' => 5066,
            'TCP' => 5060,
            'UDP' => 5060,
            'TLS' => 5061,
            default => 7443,
        };
    }

    private static function wsPath(array $picked, string $fallback): string
    {
        if (! $picked['set']) {
            $picked = ['set' => true, 'value' => $fallback];
        }
        $path = trim((string) $picked['value']);
        if ($path === '') {
            return '';
        }

        return str_starts_with($path, '/') ? $path : '/'.$path;
    }

    private static function dndMode(array $picked, string $fallback): string
    {
        if (! $picked['set']) {
            return self::normalizeDndMode($fallback, 'local');
        }

        return self::normalizeDndMode((string) ($picked['value'] ?? ''), $fallback);
    }

    /**
     * Values the TalkPhone app reads: local, server (server API), serverCode (feature codes).
     */
    private static function normalizeDndMode(string $value, string $fallback): string
    {
        return self::canonicalDndMode($value) ?? self::canonicalDndMode($fallback) ?? 'local';
    }

    private static function canonicalDndMode(string $value): ?string
    {
        $value = strtolower(trim($value));
        $value = str_replace(['_', '-'], '', $value);

        return match ($value) {
            'local' => 'local',
            'server', 'api' => 'server',
            'servercode' => 'serverCode',
            default => null,
        };
    }

    private static function featureCode(array $picked, string $fallback): string
    {
        if (! $picked['set']) {
            return $fallback;
        }
        $code = trim((string) $picked['value']);

        return $code === '' ? $fallback : $code;
    }

    private static function mediaTransport(array $picked, string $fallback): string
    {
        $value = strtoupper(trim((string) ($picked['value'] ?? '')));
        if ($value === 'RTP' || $value === 'SRTP') {
            return $value;
        }

        return strtoupper($fallback) === 'RTP' ? 'RTP' : 'SRTP';
    }

    /**
     * @param  list<string>  $fallback
     * @return list<string>
     */
    private static function codecs(array $picked, array $fallback): array
    {
        if (! $picked['set']) {
            return $fallback;
        }

        $raw = $picked['value'];
        if (is_array($raw)) {
            $parts = $raw;
        } else {
            $parts = preg_split('/\s*,\s*/', trim((string) $raw)) ?: [];
        }

        $codecs = [];
        foreach ($parts as $part) {
            $alias = self::CODEC_ALIASES[strtolower(trim((string) $part))] ?? null;
            if ($alias !== null && ! in_array($alias, $codecs, true)) {
                $codecs[] = $alias;
            }
        }

        return $codecs === [] ? $fallback : $codecs;
    }

    /**
     * @param  list<string>  $fallback
     * @return list<string>
     */
    private static function videoCodecs(array $picked, array $fallback): array
    {
        if (! $picked['set']) {
            return $fallback;
        }

        $value = strtolower(trim((string) $picked['value']));
        if (in_array($value, ['none', 'off', 'false'], true)) {
            return [];
        }

        $parts = preg_split('/\s*,\s*/', trim((string) $picked['value'])) ?: [];
        $codecs = [];
        foreach ($parts as $part) {
            $alias = self::VIDEO_CODEC_ALIASES[strtolower(trim((string) $part))] ?? null;
            if ($alias !== null && ! in_array($alias, $codecs, true)) {
                $codecs[] = $alias;
            }
        }

        return $codecs === [] ? $fallback : $codecs;
    }

    /**
     * @return list<array{label: string, value: string, type: string}>
     */
    /**
     * @return list<array{label: string, value: string, type: string}>
     */
    public static function normalizeSoftkeyList(mixed $raw): array
    {
        if (is_string($raw)) {
            $trimmed = trim($raw);
            if ($trimmed === '') {
                return [];
            }
            $decoded = json_decode($trimmed, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($raw)) {
            return [];
        }

        $keys = [];
        foreach ($raw as $item) {
            $key = self::normalizeSoftkeyItem($item);
            if ($key === null) {
                continue;
            }
            $keys[] = $key;
            if (count($keys) >= 32) {
                break;
            }
        }

        return $keys;
    }

    /**
     * @return array{label: string, value: string, type: string}|null
     */
    public static function normalizeSoftkeyItem(mixed $item): ?array
    {
        if (! is_array($item)) {
            return null;
        }
        $type = self::normalizeSoftkeyType((string) ($item['type'] ?? $item['key_type'] ?? 'dial'));
        $value = trim((string) ($item['value'] ?? $item['number'] ?? $item['target'] ?? $item['key_value'] ?? ''));
        if ($type === 'park') {
            $value = self::parkSlotDigits($value) ?? $value;
        }
        if ($value === '' && ! in_array($type, self::SOFTKEY_VALUE_OPTIONAL_TYPES, true)) {
            return null;
        }
        $value = mb_substr($value, 0, 80);
        $label = trim((string) ($item['label'] ?? $item['key_label'] ?? ''));
        if ($label === '') {
            $label = $value !== ''
                ? $value
                : (self::SOFTKEY_ACTION_LABELS[$type] ?? ucfirst($type));
        }

        return [
            'label' => mb_substr($label, 0, 40),
            'value' => $value,
            'type' => $type,
        ];
    }

    /// Bare slot digits from a park value ('*5901', 'sip:*5901@pbx',
    /// 'park+*5901@pbx'), or null when no 3-6 digit slot is present.
    public static function parkSlotDigits(string $raw): ?string
    {
        $value = trim($raw);
        $lt = strpos($value, '<');
        $gt = strpos($value, '>');
        if ($lt !== false && $gt !== false && $gt > $lt) {
            $value = substr($value, $lt + 1, $gt - $lt - 1);
        }
        $value = strtolower($value);
        if (str_starts_with($value, 'sips:')) {
            $value = substr($value, 5);
        } elseif (str_starts_with($value, 'sip:')) {
            $value = substr($value, 4);
        }
        $at = strpos($value, '@');
        if ($at !== false) {
            $value = substr($value, 0, $at);
        }
        if (str_starts_with($value, 'park+')) {
            $value = substr($value, 5);
        }
        if (str_starts_with($value, '*')) {
            $value = substr($value, 1);
        }

        return preg_match('/^\d{3,6}$/', $value) === 1 ? $value : null;
    }

    public static function normalizeSoftkeyType(string $raw): string
    {
        $normalized = strtolower((string) preg_replace('/[\s_-]+/', '', $raw));

        return match ($normalized) {
            'blf', 'presence', 'monitor', 'blfkey', 'busylamp' => 'blf',
            'park', 'parkcall', 'valetpark' => 'park',
            'retrieve', 'retrievepark', 'pickup', 'parkretrieve' => 'park',
            'feature', 'featurecode', 'star', 'code' => 'feature',
            'voicemail', 'vm', 'mailbox', 'checkvoicemail' => 'voicemail',
            'dnd', 'donotdisturb' => 'dnd',
            'redial', 'lastnumber', 'lastnumberredial' => 'redial',
            'hold', 'holdcall' => 'hold',
            'transfer', 'blindtransfer', 'xfer' => 'transfer',
            'mute', 'mutecall' => 'mute',
            'hangup', 'endcall', 'release' => 'hangup',
            'dtmf', 'tone', 'tones', 'senddtmf' => 'dtmf',
            default => 'dial',
        };
    }

    /**
     * @return list<array{label: string, value: string, type: string}>
     */
    private static function softkeys(array $picked): array
    {
        if (! $picked['set']) {
            return [];
        }

        return self::normalizeSoftkeyList($picked['value']);
    }

    /**
     * @param  list<array{label: string, value: string, type: string}>  $keys
     */
    private static function encodeSoftkeys(array $keys): string
    {
        return json_encode($keys, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '[]';
    }

    private static function expires(array $picked, int $fallback): int
    {
        if ($picked['set'] && is_numeric($picked['value'])) {
            $expires = (int) $picked['value'];
            if ($expires >= 60 && $expires <= 86400) {
                return $expires;
            }
        }

        return $fallback >= 60 && $fallback <= 86400 ? $fallback : 600;
    }

    /**
     * 12 lowercase hex digits, or null when the value is not a MAC.
     */
    public static function normalizeMac(string $raw): ?string
    {
        $hex = strtolower((string) preg_replace('/[^0-9a-f]/i', '', $raw));
        if (! preg_match('/^[0-9a-f]{12}$/', $hex)) {
            return null;
        }
        if ($hex === '000000000000' || $hex === '020000000000') {
            return null;
        }

        return $hex;
    }

    /**
     * Locally administered unicast address. The phone adopts this value
     * from the provisioning link and sends it on the phone-book download.
     */
    public static function generateMac(): string
    {
        $bytes = random_bytes(6);
        $bytes[0] = chr((ord($bytes[0]) | 0x02) & 0xFE);

        return bin2hex($bytes);
    }

    private static function truthy(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
