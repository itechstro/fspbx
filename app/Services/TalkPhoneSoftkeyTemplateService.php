<?php

namespace App\Services;

use App\Models\TalkPhoneSoftkeyTemplate;
use App\Models\TalkPhoneSoftkeyTemplateKey;
use App\Services\Provisioning\TalkPhoneSettings;
use Illuminate\Support\Facades\DB;

class TalkPhoneSoftkeyTemplateService
{
    public function save(array $data, ?TalkPhoneSoftkeyTemplate $template = null): TalkPhoneSoftkeyTemplate
    {
        return DB::transaction(function () use ($data, $template) {
            $template ??= new TalkPhoneSoftkeyTemplate();

            $template->fill([
                'domain_uuid' => $template->exists ? $template->domain_uuid : session('domain_uuid'),
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'enabled' => $data['enabled'] ?? 'true',
            ]);
            $template->save();

            $this->syncKeys($template, $data['keys'] ?? []);

            return $template->fresh(['keys']);
        });
    }

    public function delete(iterable $templates): int
    {
        $count = 0;

        DB::transaction(function () use ($templates, &$count) {
            foreach ($templates as $template) {
                $template->keys()->delete();
                $template->delete();
                $count++;
            }
        });

        return $count;
    }

    public function duplicate(TalkPhoneSoftkeyTemplate $template, ?string $domainUuid = null): TalkPhoneSoftkeyTemplate
    {
        return DB::transaction(function () use ($template, $domainUuid) {
            $copy = TalkPhoneSoftkeyTemplate::create([
                'domain_uuid' => $domainUuid ?: session('domain_uuid'),
                'name' => $this->copyName($template->name),
                'description' => $template->description,
                'enabled' => $template->enabled,
            ]);

            $this->syncKeys($copy, $template->keys->map(fn ($key) => [
                'key_index' => $key->key_index,
                'key_type' => $key->key_type,
                'key_value' => $key->key_value,
                'key_label' => $key->key_label,
            ])->all());

            return $copy->fresh(['keys']);
        });
    }

    /**
     * Enabled templates for one tenant, shaped for the TalkPhone settings forms.
     *
     * @return list<array{value: string, label: string, description: string, keys: list<array{label: string, value: string, type: string}>}>
     */
    public function options(string $domainUuid): array
    {
        $templates = TalkPhoneSoftkeyTemplate::query()
            ->where('domain_uuid', $domainUuid)
            ->where('enabled', 'true')
            ->with('keys')
            ->orderBy('name')
            ->get();

        return $templates->map(function (TalkPhoneSoftkeyTemplate $template) {
            $raw = $template->keys->map(fn ($key) => [
                'label' => $key->key_label,
                'value' => $key->key_value,
                'type' => $key->key_type,
            ])->all();

            return [
                'value' => $template->talkphone_softkey_template_uuid,
                'label' => $template->name,
                'description' => (string) ($template->description ?? ''),
                'keys' => TalkPhoneSettings::normalizeSoftkeyList($raw),
            ];
        })->values()->all();
    }

    private function syncKeys(TalkPhoneSoftkeyTemplate $template, mixed $keys): void
    {
        $template->keys()->delete();

        if (empty($keys) || ! is_array($keys)) {
            return;
        }

        $index = 0;
        foreach ($keys as $key) {
            if (! is_array($key)) {
                continue;
            }
            $normalized = TalkPhoneSettings::normalizeSoftkeyItem($key);
            if ($normalized === null) {
                continue;
            }
            $index++;
            TalkPhoneSoftkeyTemplateKey::create([
                'talkphone_softkey_template_uuid' => $template->talkphone_softkey_template_uuid,
                'key_index' => $index,
                'key_type' => $normalized['type'],
                'key_value' => $normalized['value'],
                'key_label' => $normalized['label'],
            ]);
        }
    }

    private function copyName(?string $name): string
    {
        $base = trim((string) $name);
        $name = $base === '' ? __('TalkPhone Softkey Template') : $base;

        $suffix = ' (' . __('Copy') . ')';

        return mb_substr($name, 0, max(0, 100 - mb_strlen($suffix))) . $suffix;
    }
}
