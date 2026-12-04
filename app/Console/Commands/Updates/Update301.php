<?php

namespace App\Console\Commands\Updates;

use App\Models\DialplanDetails;
use App\Models\Dialplans;
use App\Services\DialplanService;
use Illuminate\Support\Facades\DB;

class Update301
{
    /**
     * Dialplans that set voicemail_id before launching the Lua app.
     * Those paths already pause once inside the voicemail script.
     */
    private const MAILBOX_KNOWN_DIALPLANS = [
        'vmain_user',
        'extension-to-voicemail',
        'send_to_voicemail',
    ];

    public function apply(): bool
    {
        $service = app(DialplanService::class);
        $changed = 0;

        DB::transaction(function () use ($service, &$changed) {
            foreach (self::MAILBOX_KNOWN_DIALPLANS as $name) {
                $changed += $this->removeSleepsFromDialplan($name, null, $service);
            }

            // *98 with a mailbox in the dial string already pauses in Lua.
            // Keep the sleep on plain *98 / vmain, which still prompts for an ID.
            $changed += $this->removeSleepsFromDialplan('vmain', 1, $service);
        });

        if ($changed > 0) {
            $service->clearDialplanCache('global');
            echo "Removed {$changed} redundant voicemail dialplan sleep action(s).\n";
        } else {
            echo "Voicemail dialplan sleeps already reduced.\n";
        }

        return true;
    }

    private function removeSleepsFromDialplan(string $name, ?int $group, DialplanService $service): int
    {
        $changed = 0;

        Dialplans::query()
            ->where('dialplan_name', $name)
            ->orderBy('dialplan_uuid')
            ->each(function (Dialplans $dialplan) use ($group, $service, &$changed) {
                $query = DialplanDetails::query()
                    ->where('dialplan_uuid', $dialplan->dialplan_uuid)
                    ->where('dialplan_detail_tag', 'action')
                    ->where('dialplan_detail_type', 'sleep')
                    ->where('dialplan_detail_data', '1000');

                if ($group !== null) {
                    $query->where('dialplan_detail_group', $group);
                }

                $removed = $query->delete();
                if ($removed < 1 && ! str_contains((string) $dialplan->dialplan_xml, 'application="sleep" data="1000"')) {
                    return;
                }

                $rows = $service->normalizedDetails(
                    DialplanDetails::query()
                        ->where('dialplan_uuid', $dialplan->dialplan_uuid)
                        ->orderBy('dialplan_detail_group')
                        ->orderBy('dialplan_detail_order')
                        ->get()
                        ->map(fn (DialplanDetails $detail) => $detail->getAttributes())
                        ->all()
                );

                $dialplan->dialplan_xml = $service->buildXml($dialplan, $rows);
                $dialplan->save();
                $changed += max(1, (int) $removed);
            });

        return $changed;
    }
}
