<?php

namespace App\Jobs;

use App\Models\Extensions;
use Illuminate\Bus\Queueable;
use Illuminate\Support\Facades\Redis;
use App\Services\FreeswitchEslService;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class FireDndPresenceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 5;
    public $maxExceptions = 3;
    public $timeout = 30;
    public $failOnTimeout = true;
    public $backoff = 30;
    public $deleteWhenMissingModels = true;

    public string $extensionId;

    public function __construct(string $extensionId)
    {
        $this->extensionId = $extensionId;
    }

    public function handle()
    {
        Redis::throttle('freeswith')->allow(2)->every(1)->then(function () {
            $esl = new FreeswitchEslService();

            $ext = Extensions::with('domain')->find($this->extensionId);
            if (! $ext || ! $ext->domain) {
                logger('FireDndPresenceJob: extension or domain not found for id '.$this->extensionId);
                return;
            }

            $domainName = $ext->domain->domain_name;
            $extension = $ext->extension;
            $enabled = filter_var($ext->do_not_disturb, FILTER_VALIDATE_BOOLEAN);

            $cmd = sprintf(
                "luarun lua/dnd_notify.lua %s %s %s",
                escapeshellarg($extension),
                escapeshellarg($domainName),
                $enabled ? 'true' : 'false'
            );

            logger('FireDndPresenceJob sending ESL: '.$cmd);
            $esl->executeCommand($cmd);
        }, function () {
            return $this->release(15);
        });
    }
}
