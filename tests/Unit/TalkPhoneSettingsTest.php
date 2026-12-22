<?php

namespace Tests\Unit;

use App\Services\Provisioning\TalkPhoneSettings;
use PHPUnit\Framework\TestCase;

class TalkPhoneSettingsTest extends TestCase
{
    public function test_defaults_when_nothing_is_set(): void
    {
        $settings = TalkPhoneSettings::resolve([], []);

        $this->assertSame('cloudplay_talk', $settings['pbxType']);
        $this->assertSame('WSS', $settings['transport']);
        $this->assertSame(7443, $settings['port']);
        $this->assertSame('', $settings['wsPath']);
        $this->assertSame('SRTP', $settings['mediaTransport']);
        $this->assertSame('*97', $settings['voicemailNumber']);
        $this->assertSame('server', $settings['dndMode']);
        $this->assertSame('*78', $settings['dndOn']);
        $this->assertSame('*79', $settings['dndOff']);
        $this->assertSame(['opus', 'G722', 'PCMU', 'PCMA'], $settings['codecs']);
        $this->assertSame(['VP8', 'H264'], $settings['videoCodecs']);
        $this->assertFalse($settings['allowBadCertificate']);
        $this->assertSame(600, $settings['registerExpires']);
        $this->assertSame([], $settings['softkeys']);
    }

    public function test_device_settings_override_domain_settings(): void
    {
        $settings = TalkPhoneSettings::resolve(
            [
                'transport' => 'tcp',
                'port' => '5060',
                'codecs' => 'PCMU, opus',
                'voicemail_number' => '',
            ],
            [
                'talkphone_transport' => 'TLS',
                'talkphone_port' => '5061',
                'talkphone_codecs' => 'opus',
                'talkphone_voicemail_number' => '*98',
                'talkphone_ws_path' => 'ws',
            ]
        );

        $this->assertSame('TCP', $settings['transport']);
        $this->assertSame(5060, $settings['port']);
        $this->assertSame(['PCMU', 'opus'], $settings['codecs']);
        $this->assertSame('', $settings['voicemailNumber']);
        $this->assertSame('/ws', $settings['wsPath']);
    }

    public function test_ilbc_codec_is_kept_in_canonical_form(): void
    {
        $settings = TalkPhoneSettings::resolve(['codecs' => 'ilbc, PCMU, G722'], []);

        $this->assertSame(['iLBC', 'PCMU', 'G722'], $settings['codecs']);

        $settings = TalkPhoneSettings::resolve([], ['talkphone_codecs' => 'PCMA,iLBC']);

        $this->assertSame(['PCMA', 'iLBC'], $settings['codecs']);
    }

    public function test_blank_device_values_do_not_hide_domain_settings(): void
    {
        $settings = TalkPhoneSettings::resolve(
            [
                'transport' => '',
                'port' => ' ',
                'codecs' => '',
                'media_transport' => '',
            ],
            [
                'talkphone_transport' => 'TLS',
                'talkphone_port' => '5061',
                'talkphone_codecs' => 'opus,PCMU',
                'talkphone_media_transport' => 'rtp',
            ]
        );

        $this->assertSame('TLS', $settings['transport']);
        $this->assertSame(5061, $settings['port']);
        $this->assertSame(['opus', 'PCMU'], $settings['codecs']);
        $this->assertSame('RTP', $settings['mediaTransport']);
    }

    public function test_domain_settings_apply_when_the_device_has_none(): void
    {
        $settings = TalkPhoneSettings::resolve([], [
            'talkphone_transport' => 'WS',
            'talkphone_media_transport' => 'rtp',
            'talkphone_allow_bad_certificate' => 'true',
            'talkphone_register_expires' => '1200',
        ]);

        $this->assertSame('WS', $settings['transport']);
        $this->assertSame(5066, $settings['port']);
        $this->assertSame('RTP', $settings['mediaTransport']);
        $this->assertTrue($settings['allowBadCertificate']);
        $this->assertSame(1200, $settings['registerExpires']);
    }

    public function test_payload_shape(): void
    {
        $payload = TalkPhoneSettings::payload('Jane Doe', '1001', 'secret', 'pbx.example.com', '0a65297198ba', TalkPhoneSettings::resolve([], []));

        $this->assertSame(1, $payload['v']);
        $this->assertSame('talkphone', $payload['app']);
        $this->assertSame('Jane Doe', $payload['displayName']);
        $this->assertSame('1001', $payload['sipUri']);
        $this->assertSame('secret', $payload['password']);
        $this->assertSame('pbx.example.com', $payload['server']);
        $this->assertSame('', TalkPhoneSettings::resolve([], [])['server']);
        $this->assertSame('talk', $payload['pbxType']);
        $this->assertSame('server', $payload['dndMode']);
        $this->assertSame('*78', $payload['dndOn']);
        $this->assertSame('*79', $payload['dndOff']);
        $this->assertSame(['opus', 'G722', 'PCMU', 'PCMA'], $payload['codecs']);
        $this->assertSame(['VP8', 'H264'], $payload['videoCodecs']);
        $this->assertSame('0a65297198ba', $payload['mac']);
        $this->assertSame([], $payload['softkeys']);
        $this->assertSame('*', $payload['parkDialPrefix']);
        $this->assertSame('park+*', $payload['parkBlfPrefix']);
    }

    public function test_softkeys_use_the_extension_list_or_the_tenant_profile(): void
    {
        $domain = [
            'talkphone_pbx_type' => 'cloudplay_talk',
            'talkphone_profile_cloudplay_talk' => json_encode([
                'softkeys' => [
                    ['label' => 'Front desk', 'value' => '1000', 'type' => 'blf'],
                    ['label' => 'skip', 'value' => ''],
                    ['number' => '200', 'type' => 'speed dial'],
                ],
            ]),
        ];

        $fromTenant = TalkPhoneSettings::resolve([], $domain);
        $this->assertSame([
            ['label' => 'Front desk', 'value' => '1000', 'type' => 'blf'],
            ['label' => '200', 'value' => '200', 'type' => 'dial'],
        ], $fromTenant['softkeys']);

        $override = TalkPhoneSettings::resolve([
            'softkeys' => '[{"label":"Security","value":"sip:2001@pbx.example","type":"presence"}]',
        ], $domain);
        $this->assertSame([
            ['label' => 'Security', 'value' => 'sip:2001@pbx.example', 'type' => 'blf'],
        ], $override['softkeys']);

        $cleared = TalkPhoneSettings::resolve(['softkeys' => '[]'], $domain);
        $this->assertSame([], $cleared['softkeys']);

        $blank = TalkPhoneSettings::resolve(['softkeys' => ' '], $domain);
        $this->assertSame($fromTenant['softkeys'], $blank['softkeys']);

        $payload = TalkPhoneSettings::payload(
            'Jane Doe',
            '1001',
            'secret',
            'pbx.example.com',
            '0a65297198ba',
            $fromTenant
        );
        $this->assertSame($fromTenant['softkeys'], $payload['softkeys']);
    }

    public function test_generated_mac_is_a_local_unicast_address(): void
    {
        $mac = TalkPhoneSettings::generateMac();

        $this->assertSame(12, strlen($mac));
        $this->assertSame($mac, TalkPhoneSettings::normalizeMac($mac));
        $octet = hexdec(substr($mac, 0, 2));
        $this->assertSame(0x02, $octet & 0x03);
        $this->assertNull(TalkPhoneSettings::normalizeMac(''));
        $this->assertSame('00a85a00fa91', TalkPhoneSettings::normalizeMac('00:A8:5A:00:FA:91'));
    }

    public function test_server_dnd_uses_the_talk_feature_codes(): void
    {
        $settings = TalkPhoneSettings::resolve([], [
            'talkphone_dnd_mode' => 'serverCode',
            'talkphone_dnd_on' => '*78',
            'talkphone_dnd_off' => '*79',
        ]);

        $this->assertSame('serverCode', $settings['dndMode']);
        $this->assertSame('*78', $settings['dndOn']);
        $this->assertSame('*79', $settings['dndOff']);

        $device = TalkPhoneSettings::resolve([
            'dnd_mode' => 'local',
        ], [
            'talkphone_dnd_mode' => 'server',
        ]);
        $this->assertSame('local', $device['dndMode']);

        $api = TalkPhoneSettings::resolve([
            'dnd_mode' => 'api',
        ], [
            'talkphone_dnd_mode' => 'serverCode',
        ]);
        $this->assertSame('server', $api['dndMode']);
    }


    public function test_payload_uses_the_phone_pbx_ids(): void
    {
        $settings = TalkPhoneSettings::resolve([
            'pbx_type' => 'mitel_mx_one',
        ], []);

        $this->assertSame('mitel_mx_one', $settings['pbxType']);

        $payload = TalkPhoneSettings::payload('Jane Doe', '1001', 'secret', 'pbx.example.com', '0a65297198ba', $settings);

        $this->assertSame('mitel_mxone', $payload['pbxType']);
        $this->assertSame('mitel_mivb', TalkPhoneSettings::phonePbxType('mitel_mivoice_business'));
        $this->assertSame('other', TalkPhoneSettings::phonePbxType('other_sip'));
        $this->assertSame('talk', TalkPhoneSettings::phonePbxType('cloudplay_talk'));
    }

    public function test_unknown_pbx_type_uses_the_cloudplay_talk_profile(): void
    {
        $settings = TalkPhoneSettings::resolve([
            'pbx_type' => 'not-a-pbx',
        ], []);

        $this->assertSame('cloudplay_talk', $settings['pbxType']);
        $this->assertSame('WSS', $settings['transport']);
        $this->assertSame(7443, $settings['port']);
        $this->assertSame('CloudPLAY Talk', TalkPhoneSettings::profile('cloudplay_talk')['label']);
        $this->assertSame(
            ['CloudPLAY Talk', 'Mitel MiVoice MX-ONE', 'Mitel MiVoice Business', 'Other SIP Server'],
            array_column(TalkPhoneSettings::profiles(), 'label')
        );
    }

    public function test_saved_pbx_profile_replaces_only_that_type(): void
    {
        $profiles = TalkPhoneSettings::profilesWith([
            'mitel_mx_one' => [
                'transport' => 'tls',
                'port' => '5061',
                'voicemail_number' => '888',
                'media_transport' => 'rtp',
            ],
        ]);

        $this->assertSame('TLS', $profiles['mitel_mx_one']['transport']);
        $this->assertSame('5061', $profiles['mitel_mx_one']['port']);
        $this->assertSame('888', $profiles['mitel_mx_one']['voicemail_number']);
        $this->assertSame('RTP', $profiles['mitel_mx_one']['media_transport']);
        $this->assertSame('Mitel MiVoice MX-ONE', $profiles['mitel_mx_one']['label']);
        $this->assertSame('7443', $profiles['cloudplay_talk']['port']);
        $this->assertSame('UDP', $profiles['mitel_mivoice_business']['transport']);
        $this->assertSame('5060', $profiles['mitel_mivoice_business']['port']);
        $this->assertSame('RTP', $profiles['mitel_mivoice_business']['media_transport']);
    }

    public function test_mx_one_and_mivb_default_to_udp(): void
    {
        foreach (['mitel_mx_one', 'mitel_mivoice_business'] as $type) {
            $settings = TalkPhoneSettings::resolve(['pbx_type' => $type], []);

            $this->assertSame('UDP', $settings['transport']);
            $this->assertSame(5060, $settings['port']);
            $this->assertSame('RTP', $settings['mediaTransport']);
            $this->assertSame(['PCMU', 'PCMA', 'G722'], $settings['codecs']);
            $this->assertSame(['H264'], $settings['videoCodecs']);
            $this->assertSame('', $settings['parkDialPrefix']);
            $this->assertSame('', $settings['parkBlfPrefix']);
            $this->assertSame('serverCode', $settings['dndMode']);
            $this->assertSame('', $settings['voicemailNumber']);
            $this->assertSame('PCMU,PCMA,G722,opus', TalkPhoneSettings::profile($type)['codec_choices']);
            $this->assertSame('H264', TalkPhoneSettings::profile($type)['video_codec_choices']);
        }

        $mxOne = TalkPhoneSettings::resolve(['pbx_type' => 'mitel_mx_one'], []);
        $this->assertSame('*27#', $mxOne['dndOn']);
        $this->assertSame('#27#', $mxOne['dndOff']);

        $mivb = TalkPhoneSettings::resolve(['pbx_type' => 'mitel_mivoice_business'], []);
        $this->assertSame('*5', $mivb['dndOn']);
        $this->assertSame('#5', $mivb['dndOff']);

        $talk = TalkPhoneSettings::resolve(['pbx_type' => 'cloudplay_talk'], []);
        $this->assertSame('WSS', $talk['transport']);
        $this->assertSame(7443, $talk['port']);
        $this->assertSame('SRTP', $talk['mediaTransport']);
        $this->assertSame('server', $talk['dndMode']);
        $this->assertSame('*78', $talk['dndOn']);
        $this->assertSame('*79', $talk['dndOff']);

        $other = TalkPhoneSettings::resolve(['pbx_type' => 'other_sip'], []);
        $this->assertSame('local', $other['dndMode']);

        $kept = TalkPhoneSettings::normalizeProfile(
            ['dnd_mode' => 'not-a-mode'],
            TalkPhoneSettings::builtinProfiles()['cloudplay_talk']
        );
        $this->assertSame('server', $kept['dnd_mode']);
    }

    public function test_tenant_values_stay_on_the_selected_pbx_type(): void
    {
        $domain = [
            'talkphone_pbx_type' => 'cloudplay_talk',
            'talkphone_transport' => 'WS',
            'talkphone_profile_mitel_mx_one' => json_encode([
                'transport' => 'TLS',
                'port' => '5061',
            ]),
        ];

        $mitel = TalkPhoneSettings::resolve(['pbx_type' => 'mitel_mx_one'], $domain);
        $this->assertSame('TLS', $mitel['transport']);
        $this->assertSame(5061, $mitel['port']);

        $talk = TalkPhoneSettings::resolve(['pbx_type' => 'cloudplay_talk'], $domain);
        $this->assertSame('WS', $talk['transport']);
        $this->assertSame(5066, $talk['port']);

        $other = TalkPhoneSettings::resolve(['pbx_type' => 'other_sip'], $domain);
        $this->assertSame('WSS', $other['transport']);
        $this->assertSame(7443, $other['port']);

        $profiles = TalkPhoneSettings::effectiveProfiles($domain);
        $this->assertSame('TLS', $profiles['mitel_mx_one']['transport']);
        $this->assertSame('WS', $profiles['cloudplay_talk']['transport']);
        $this->assertSame('WSS', $profiles['other_sip']['transport']);
    }

    public function test_push_copies_only_checked_fields_onto_matching_extensions(): void
    {
        $keys = TalkPhoneSettings::pushKeys([
            'push' => ['transport' => true, 'port' => false, 'voicemail_number' => 'yes'],
        ]);
        $this->assertSame(['transport', 'voicemail_number'], $keys);

        $this->assertTrue(TalkPhoneSettings::extensionReceivesPush(
            ['pbx_type' => 'mitel_mx_one', 'transport' => 'TLS'],
            'mitel_mx_one',
            'cloudplay_talk',
            false
        ));
        $this->assertFalse(TalkPhoneSettings::extensionReceivesPush(
            ['pbx_type' => 'cloudplay_talk'],
            'mitel_mx_one',
            'cloudplay_talk',
            false
        ));
        $this->assertTrue(TalkPhoneSettings::extensionReceivesPush(
            [],
            'mitel_mx_one',
            'mitel_mx_one',
            false
        ));
        $this->assertTrue(TalkPhoneSettings::extensionReceivesPush(
            ['pbx_type' => 'cloudplay_talk'],
            'mitel_mx_one',
            'cloudplay_talk',
            true
        ));

        $updated = TalkPhoneSettings::applyPushedSettings([
            'pbx_type' => 'mitel_mx_one',
            'transport' => 'TLS',
            'port' => '5061',
            'voicemail_number' => '*97',
            'custom' => 'keep',
        ], [
            'transport' => 'UDP',
            'voicemail_number' => '',
            'ws_path' => '',
        ], ['transport', 'voicemail_number', 'ws_path']);

        $this->assertSame('UDP', $updated['transport']);
        $this->assertSame('', $updated['voicemail_number']);
        $this->assertSame('5061', $updated['port']);
        $this->assertSame('keep', $updated['custom']);
        $this->assertArrayNotHasKey('ws_path', $updated);
    }

    public function test_tenant_server_overrides_the_tenant_address(): void
    {
        $settings = TalkPhoneSettings::resolve(['pbx_type' => 'mitel_mx_one'], [
            'talkphone_profile_mitel_mx_one' => json_encode([
                'server' => 'https://mxone.example.com:5060/sip',
            ]),
        ]);
        $this->assertSame('mxone.example.com', $settings['server']);
        $this->assertSame('mxone.example.com', TalkPhoneSettings::serverForPayload($settings['server'], 'tenant.example.com'));

        $own = TalkPhoneSettings::resolve([
            'pbx_type' => 'mitel_mx_one',
            'server' => 'ext.example.com',
        ], [
            'talkphone_profile_mitel_mx_one' => json_encode(['server' => 'mxone.example.com']),
        ]);
        $this->assertSame('ext.example.com', $own['server']);
        $this->assertSame('tenant.example.com', TalkPhoneSettings::serverForPayload('', 'tenant.example.com'));
    }

    public function test_unticked_tenant_changes_keep_the_extension_value(): void
    {
        $hold = TalkPhoneSettings::fieldsToHold([
            'transport' => 'UDP',
            'port' => '5060',
            'voicemail_number' => '*97',
        ], [
            'transport' => 'TCP',
            'port' => '5060',
            'voicemail_number' => '1000',
        ], ['voicemail_number']);

        $this->assertSame(['transport' => 'UDP'], $hold);

        $kept = TalkPhoneSettings::applyHeldSettings([
            'port' => '5070',
        ], $hold);
        $this->assertSame('UDP', $kept['transport']);
        $this->assertSame('5070', $kept['port']);
    }

    public function test_video_codecs_follow_the_saved_list(): void
    {
        $cleared = TalkPhoneSettings::resolve([], [
            'talkphone_video_codecs' => 'none',
        ]);
        $this->assertSame([], $cleared['videoCodecs']);

        $selected = TalkPhoneSettings::resolve([
            'video_codecs' => 'av1, h.264, vp8',
        ], [
            'talkphone_video_codecs' => 'VP9',
        ]);
        $this->assertSame(['AV1', 'H264', 'VP8'], $selected['videoCodecs']);
    }

    public function test_disabled_device_settings_are_ignored(): void
    {
        $map = TalkPhoneSettings::mapDeviceSettings([
            (object) [
                'device_setting_subcategory' => 'transport',
                'device_setting_value' => 'TLS',
                'device_setting_enabled' => 'false',
            ],
            (object) [
                'device_setting_subcategory' => 'port',
                'device_setting_value' => '5061',
                'device_setting_enabled' => 'true',
            ],
        ]);

        $settings = TalkPhoneSettings::resolve($map, []);

        $this->assertSame('WSS', $settings['transport']);
        $this->assertSame(5061, $settings['port']);
    }
    public function test_expanded_softkey_types_aliases_and_action_labels(): void
    {
        $settings = TalkPhoneSettings::resolve([
            'softkeys' => json_encode([
                ['label' => 'Park 1', 'value' => '*5901', 'type' => 'park'],
                ['label' => '', 'value' => '*5901', 'type' => 'retrieve'],
                ['label' => '', 'value' => '', 'type' => 'voicemail'],
                ['label' => '', 'value' => '', 'type' => 'do not disturb'],
                ['label' => 'Redial', 'value' => '', 'type' => 'last-number'],
                ['label' => 'Hold', 'value' => '', 'type' => 'hold'],
                ['label' => 'Mute', 'value' => '', 'type' => 'mute'],
                ['label' => '', 'value' => '', 'type' => 'hang up'],
                ['label' => 'Pickup', 'value' => '*8', 'type' => 'feature'],
                ['label' => 'Transfer', 'value' => '200', 'type' => 'xfer'],
                ['label' => 'DTMF', 'value' => '1', 'type' => 'tone'],
                ['label' => 'Drop me', 'value' => '', 'type' => 'dial'],
                ['label' => 'Presence', 'value' => 'sip:300@pbx', 'type' => 'presence'],
                ['label' => 'Unknown', 'value' => '400', 'type' => 'something else'],
            ]),
        ], []);

        $this->assertSame([
            ['label' => 'Park 1', 'value' => '5901', 'type' => 'park'],
            ['label' => '5901', 'value' => '5901', 'type' => 'park'],
            ['label' => 'Voicemail', 'value' => '', 'type' => 'voicemail'],
            ['label' => 'DND', 'value' => '', 'type' => 'dnd'],
            ['label' => 'Redial', 'value' => '', 'type' => 'redial'],
            ['label' => 'Hold', 'value' => '', 'type' => 'hold'],
            ['label' => 'Mute', 'value' => '', 'type' => 'mute'],
            ['label' => 'Hang up', 'value' => '', 'type' => 'hangup'],
            ['label' => 'Pickup', 'value' => '*8', 'type' => 'feature'],
            ['label' => 'Transfer', 'value' => '200', 'type' => 'transfer'],
            ['label' => 'DTMF', 'value' => '1', 'type' => 'dtmf'],
            ['label' => 'Presence', 'value' => 'sip:300@pbx', 'type' => 'blf'],
            ['label' => 'Unknown', 'value' => '400', 'type' => 'dial'],
        ], $settings['softkeys']);
    }

    public function test_softkey_limits_and_clipping_are_preserved(): void
    {
        $items = [];
        for ($i = 1; $i <= 40; $i++) {
            $items[] = ['label' => str_repeat('a', 60), 'value' => str_repeat('9', 100).$i, 'type' => 'dial'];
        }
        $keys = TalkPhoneSettings::normalizeSoftkeyList($items);

        $this->assertCount(32, $keys);
        $this->assertSame(40, mb_strlen($keys[0]['label']));
        $this->assertSame(80, mb_strlen($keys[0]['value']));
    }

    public function test_templates_are_resolved_with_extension_over_tenant_precedence(): void
    {
        $template = [
            ['label' => 'Park 1', 'value' => '5901', 'type' => 'park'],
            ['label' => 'VM', 'value' => '', 'type' => 'voicemail'],
        ];
        $lookup = function (string $uuid) use ($template) {
            return $uuid === 'tenant-template' || $uuid === 'extension-template'
                ? $template
                : null;
        };
        $domain = [
            'talkphone_pbx_type' => 'cloudplay_talk',
            'talkphone_profile_cloudplay_talk' => json_encode([
                'softkey_template_uuid' => 'tenant-template',
                'softkeys' => '[]',
            ]),
        ];

        $fromTenant = TalkPhoneSettings::resolve([], $domain, 'tenant', $lookup);
        $this->assertSame($template, $fromTenant['softkeys']);

        $fromOwnTemplate = TalkPhoneSettings::resolve([
            'softkey_template_uuid' => 'extension-template',
            'softkeys' => '[{"label":"Own","value":"100","type":"dial"}]',
        ], $domain, 'tenant', $lookup);
        $this->assertSame($template, $fromOwnTemplate['softkeys']);

        $fromOwnRaw = TalkPhoneSettings::resolve([
            'softkeys' => '[{"label":"Own","value":"100","type":"dial"}]',
        ], $domain, 'tenant', $lookup);
        $this->assertSame([
            ['label' => 'Own', 'value' => '100', 'type' => 'dial'],
        ], $fromOwnRaw['softkeys']);

        $missingOwnTemplate = TalkPhoneSettings::resolve([
            'softkey_template_uuid' => 'gone',
        ], $domain, 'tenant', $lookup);
        $this->assertSame($template, $missingOwnTemplate['softkeys']);

        $missingTenantTemplate = TalkPhoneSettings::resolve([], [
            'talkphone_pbx_type' => 'cloudplay_talk',
            'talkphone_profile_cloudplay_talk' => json_encode([
                'softkey_template_uuid' => 'gone',
                'softkeys' => '[{"label":"Fallback","value":"101","type":"dial"}]',
            ]),
        ], 'tenant', $lookup);
        $this->assertSame([
            ['label' => 'Fallback', 'value' => '101', 'type' => 'dial'],
        ], $missingTenantTemplate['softkeys']);
    }

    public function test_profile_template_selection_clears_raw_softkeys_and_push_removes_stale_raw(): void
    {
        $normalized = TalkPhoneSettings::normalizeProfile([
            'softkey_template_uuid' => 'abc',
            'softkeys' => [['label' => 'Old', 'value' => '100', 'type' => 'dial']],
        ], TalkPhoneSettings::builtinProfiles()['cloudplay_talk']);

        $this->assertSame('abc', $normalized['softkey_template_uuid']);
        $this->assertSame('[]', $normalized['softkeys']);

        $pushed = TalkPhoneSettings::applyPushedSettings([
            'softkey_template_uuid' => 'old',
            'softkeys' => '[{"label":"Old","value":"100","type":"dial"}]',
            'custom' => 'keep',
        ], ['softkey_template_uuid' => 'new'], ['softkey_template_uuid']);
        $this->assertSame('new', $pushed['softkey_template_uuid']);
        $this->assertArrayNotHasKey('softkeys', $pushed);
        $this->assertSame('keep', $pushed['custom']);

        $rawPush = TalkPhoneSettings::applyPushedSettings([
            'softkey_template_uuid' => 'old',
        ], ['softkeys' => '[]'], ['softkeys']);
        $this->assertSame('[]', $rawPush['softkeys']);
        $this->assertArrayNotHasKey('softkey_template_uuid', $rawPush);
    }

}
