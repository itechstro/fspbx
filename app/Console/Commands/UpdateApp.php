<?php

namespace App\Console\Commands;

use App\Console\Commands\Updates\Update097;
use App\Console\Commands\Updates\Update101;
use App\Console\Commands\Updates\Update102;
use App\Console\Commands\Updates\Update110;
use App\Console\Commands\Updates\Update111;
use App\Console\Commands\Updates\Update112;
use App\Console\Commands\Updates\Update113;
use App\Console\Commands\Updates\Update114;
use App\Console\Commands\Updates\Update120;
use App\Console\Commands\Updates\Update121;
use App\Console\Commands\Updates\Update131;
use App\Console\Commands\Updates\Update140;
use App\Console\Commands\Updates\Update145;
use App\Console\Commands\Updates\Update150;
use App\Console\Commands\Updates\Update160;
use App\Console\Commands\Updates\Update161;
use App\Console\Commands\Updates\Update162;
use App\Console\Commands\Updates\Update163;
use App\Console\Commands\Updates\Update164;
use App\Console\Commands\Updates\Update165;
use App\Console\Commands\Updates\Update166;
use App\Console\Commands\Updates\Update167;
use App\Console\Commands\Updates\Update168;
use App\Console\Commands\Updates\Update169;
use App\Console\Commands\Updates\Update170;
use App\Console\Commands\Updates\Update171;
use App\Console\Commands\Updates\Update172;
use App\Console\Commands\Updates\Update174;
use App\Console\Commands\Updates\Update175;
use App\Console\Commands\Updates\Update176;
use App\Console\Commands\Updates\Update177;
use App\Console\Commands\Updates\Update178;
use App\Console\Commands\Updates\Update179;
use App\Console\Commands\Updates\Update180;
use App\Console\Commands\Updates\Update181;
use App\Console\Commands\Updates\Update182;
use App\Console\Commands\Updates\Update183;
use App\Console\Commands\Updates\Update184;
use App\Console\Commands\Updates\Update185;
use App\Console\Commands\Updates\Update186;
use App\Console\Commands\Updates\Update187;
use App\Console\Commands\Updates\Update188;
use App\Console\Commands\Updates\Update189;
use App\Console\Commands\Updates\Update190;
use App\Console\Commands\Updates\Update191;
use App\Console\Commands\Updates\Update192;
use App\Console\Commands\Updates\Update193;
use App\Console\Commands\Updates\Update194;
use App\Console\Commands\Updates\Update195;
use App\Console\Commands\Updates\Update275;
use App\Console\Commands\Updates\Update276;
use App\Console\Commands\Updates\Update277;
use App\Console\Commands\Updates\Update278;
use App\Console\Commands\Updates\Update196;
use App\Console\Commands\Updates\Update197;
use App\Console\Commands\Updates\Update279;
use App\Console\Commands\Updates\Update280;
use App\Console\Commands\Updates\Update281;
use App\Console\Commands\Updates\Update282;
use App\Console\Commands\Updates\Update283;
use App\Console\Commands\Updates\Update284;
use App\Console\Commands\Updates\Update198;
use App\Console\Commands\Updates\Update199;
use App\Console\Commands\Updates\Update200;
use App\Console\Commands\Updates\Update201;
use App\Console\Commands\Updates\Update202;
use App\Console\Commands\Updates\Update203;
use App\Console\Commands\Updates\Update204;
use App\Console\Commands\Updates\Update205;
use App\Console\Commands\Updates\Update206;
use App\Console\Commands\Updates\Update207;
use App\Console\Commands\Updates\Update208;
use App\Console\Commands\Updates\Update209;
use App\Console\Commands\Updates\Update210;
use App\Console\Commands\Updates\Update211;
use App\Console\Commands\Updates\Update212;
use App\Console\Commands\Updates\Update213;
use App\Console\Commands\Updates\Update214;
use App\Console\Commands\Updates\Update215;
use App\Console\Commands\Updates\Update216;
use App\Console\Commands\Updates\Update217;
use App\Console\Commands\Updates\Update218;
use App\Console\Commands\Updates\Update219;
use App\Console\Commands\Updates\Update220;
use App\Console\Commands\Updates\Update221;
use App\Console\Commands\Updates\Update222;
use App\Console\Commands\Updates\Update223;
use App\Console\Commands\Updates\Update224;
use App\Console\Commands\Updates\Update225;
use App\Console\Commands\Updates\Update226;
use App\Console\Commands\Updates\Update227;
use App\Console\Commands\Updates\Update228;
use App\Console\Commands\Updates\Update229;
use App\Console\Commands\Updates\Update230;
use App\Console\Commands\Updates\Update231;
use App\Console\Commands\Updates\Update232;
use App\Console\Commands\Updates\Update233;
use App\Console\Commands\Updates\Update234;
use App\Console\Commands\Updates\Update235;
use App\Console\Commands\Updates\Update236;
use App\Console\Commands\Updates\Update237;
use App\Console\Commands\Updates\Update238;
use App\Console\Commands\Updates\Update239;
use App\Console\Commands\Updates\Update240;
use App\Console\Commands\Updates\Update241;
use App\Console\Commands\Updates\Update242;
use App\Console\Commands\Updates\Update243;
use App\Console\Commands\Updates\Update244;
use App\Console\Commands\Updates\Update245;
use App\Console\Commands\Updates\Update246;
use App\Console\Commands\Updates\Update247;
use App\Console\Commands\Updates\Update248;
use App\Console\Commands\Updates\Update249;
use App\Console\Commands\Updates\Update250;
use App\Console\Commands\Updates\Update251;
use App\Console\Commands\Updates\Update252;
use App\Console\Commands\Updates\Update253;
use App\Console\Commands\Updates\Update254;
use App\Console\Commands\Updates\Update255;
use App\Console\Commands\Updates\Update256;
use App\Console\Commands\Updates\Update257;
use App\Console\Commands\Updates\Update258;
use App\Console\Commands\Updates\Update259;
use App\Console\Commands\Updates\Update260;
use App\Console\Commands\Updates\Update261;
use App\Console\Commands\Updates\Update262;
use App\Console\Commands\Updates\Update263;
use App\Console\Commands\Updates\Update265;
use App\Console\Commands\Updates\Update266;
use App\Console\Commands\Updates\Update267;
use App\Console\Commands\Updates\Update268;
use App\Console\Commands\Updates\Update269;
use App\Console\Commands\Updates\Update270;
use App\Console\Commands\Updates\Update271;
use App\Console\Commands\Updates\Update272;
use App\Console\Commands\Updates\Update273;
use App\Console\Commands\Updates\Update274;
use App\Console\Commands\Updates\Update285;
use App\Console\Commands\Updates\Update286;
use App\Console\Commands\Updates\Update287;
use App\Console\Commands\Updates\Update288;
use App\Console\Commands\Updates\Update289;
use App\Console\Commands\Updates\Update290;
use App\Console\Commands\Updates\Update291;
use App\Console\Commands\Updates\Update292;
use App\Console\Commands\Updates\Update293;
use App\Console\Commands\Updates\Update294;
use App\Console\Commands\Updates\Update295;
use App\Console\Commands\Updates\Update296;
use App\Console\Commands\Updates\Update297;
use App\Console\Commands\Updates\Update298;
use App\Console\Commands\Updates\Update299;
use App\Console\Commands\Updates\Update300;
use App\Console\Commands\Updates\Update301;
use App\Console\Commands\Updates\Update302;
use App\Console\Commands\Updates\Update0917;
use App\Console\Commands\Updates\Update0918;
use App\Console\Commands\Updates\Update0924;
use App\Console\Commands\Updates\Update0925;
use App\Console\Commands\Updates\Update0926;
use App\Console\Commands\Updates\Update0940;
use App\Console\Commands\Updates\Update0941;
use App\Console\Commands\Updates\Update0942;
use App\Console\Commands\Updates\Update0951;
use App\Console\Commands\Updates\Update0955;
use App\Console\Commands\Updates\Update0961;
use App\Console\Commands\Updates\Update0965;
use App\Console\Commands\Updates\Update0966;
use App\Console\Commands\Updates\Update0967;
use App\Console\Commands\Updates\Update0969;
use App\Console\Commands\Updates\Update0970;
use App\Services\GitHubApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process as LaravelProcess;
use Symfony\Component\Process\Process;

class UpdateApp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply recent updates';

    protected $githubApiService;


    public function __construct(GitHubApiService $githubApiService)
    {
        parent::__construct();
        $this->githubApiService = $githubApiService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting update...');

        // Check the incoming lock before applying hooks or recording a new version.
        if (! $this->platformRequirementsMet()) {
            return self::FAILURE;
        }

        $currentVersion = config('app.version');

        // Always get latest version directly from the file (not the config cache)
        $versionConfigFile = base_path('config/version.php');
        $downloadedVersionArray = include($versionConfigFile);
        $downloadedVersion = $downloadedVersionArray['release'] ?? null;

        // The published asset package does not include this fork's pages.
        // npm build publishes the local frontend after the update steps.

        // Never run update hooks against a mixture of Laravel 10 classes in
        // memory and Laravel 11 classes on disk after Composer replaces vendor.
        if (version_compare($this->laravel->version(), '11.0.0', '<')) {
            $this->info('Installing Laravel 11 and restarting the updater...');
            $this->executeCommand('composer install --no-interaction', 300);
            $this->executeCommand('FSPBX_LARAVEL_11_UPGRADE=1 php artisan app:update', null);

            return self::SUCCESS;
        }

        // Define version-specific steps using an array
        $updateSteps = [
            '0.9.7' => Update097::class,
            '0.9.11' => Update097::class,
            '0.9.17' => Update0917::class,
            '0.9.18' => Update0918::class,
            '0.9.24' => Update0924::class,
            '0.9.25' => Update0925::class,
            '0.9.26' => Update0926::class,
            '0.9.40' => Update0940::class,
            '0.9.41' => Update0941::class,
            '0.9.42' => Update0942::class,
            '0.9.51' => Update0951::class,
            '0.9.55' => Update0955::class,
            '0.9.61' => Update0961::class,
            '0.9.65' => Update0965::class,
            '0.9.66' => Update0966::class,
            '0.9.67' => Update0967::class,
            '0.9.69' => Update0969::class,
            '0.9.70' => Update0970::class,
            '1.0.1' => Update101::class,
            '1.0.2' => Update102::class,
            '1.1.0' => Update110::class,
            '1.1.1' => Update111::class,
            '1.1.2' => Update112::class,
            '1.1.3' => Update113::class,
            '1.1.4' => Update114::class,
            '1.2.0' => Update120::class,
            '1.2.1' => Update121::class,
            '1.3.1' => Update131::class,
            '1.4.0' => Update140::class,
            '1.4.5' => Update145::class,
            '1.5.0' => Update150::class,
            '1.6.0' => Update160::class,
            '1.6.1' => Update161::class,
            '1.6.2' => Update162::class,
            '1.6.3' => Update163::class,
            '1.6.4' => Update164::class,
            '1.6.5' => Update165::class,
            '1.6.6' => Update166::class,
            '1.6.7' => Update167::class,
            '1.6.8' => Update168::class,
            '1.6.9' => Update169::class,
            '1.7.0' => Update170::class,
            '1.7.1' => Update171::class,
            '1.7.2' => Update172::class,
            '1.7.4' => Update174::class,
            '1.7.5' => Update175::class,
            '1.7.6' => Update176::class,
            '1.7.7' => Update177::class,
            '1.7.8' => Update178::class,
            '1.7.9' => Update179::class,
            '1.8.0' => Update180::class,
            '1.8.1' => Update181::class,
            '1.8.2' => Update182::class,
            '1.8.3' => Update183::class,
            '1.8.4' => Update184::class,
            '1.8.5' => Update185::class,
            '1.8.6' => Update186::class,
            '1.8.7' => Update187::class,
            '1.8.7.1' => Update188::class,
            '1.8.7.2' => Update189::class,
            '1.8.7.3' => Update190::class,
            '1.8.8' => Update188::class,
            '1.8.8.2' => Update194::class,
            '1.8.8.3' => Update195::class,
            '1.8.8.4' => Update196::class,
            '1.8.8.5' => Update197::class,
            '1.8.8.6' => Update198::class,
            '1.8.8.7' => Update200::class,
            '1.8.8.8' => Update201::class,
            '1.8.8.9' => Update202::class,
            '1.8.8.10' => Update203::class,
            '1.8.8.11' => Update204::class,
            '1.8.8.12' => Update205::class,
            '1.8.8.13' => Update206::class,
            '1.8.8.14' => Update207::class,
            '1.8.8.15' => Update208::class,
            '1.8.8.16' => Update209::class,
            '1.8.8.17' => Update210::class,
            '1.8.8.18' => Update211::class,
            '1.8.8.19' => Update212::class,
            '1.8.8.20' => Update213::class,
            '1.8.8.21' => Update214::class,
            '1.8.8.22' => Update215::class,
            '1.8.8.23' => Update216::class,
            '1.8.8.24' => Update217::class,
            '1.8.8.25' => Update218::class,
            '1.8.8.26' => Update219::class,
            '1.8.8.27' => Update220::class,
            '1.8.8.28' => Update221::class,
            '1.8.8.29' => Update222::class,
            '1.8.8.30' => Update223::class,
            '1.8.8.31' => Update224::class,
            '1.8.8.32' => Update225::class,
            '1.8.8.33' => Update226::class,
            '1.8.8.34' => Update227::class,
            '1.8.8.35' => Update228::class,
            '1.8.8.36' => Update229::class,
            '1.8.8.37' => Update230::class,
            '1.8.8.38' => Update231::class,
            '1.8.8.39' => Update232::class,
            '1.8.8.40' => Update233::class,
            '1.8.8.41' => Update234::class,
            '1.8.8.42' => Update235::class,
            '1.8.8.43' => Update236::class,
            '1.8.8.44' => Update237::class,
            '1.8.8.45' => Update238::class,
            '1.8.8.46' => Update239::class,
            '1.8.8.47' => Update240::class,
            '1.8.8.48' => Update241::class,
            '1.8.8.49' => Update242::class,
            '1.9.0.1' => Update243::class,
            '1.9.0.2' => Update244::class,
            '1.9.0.3' => Update245::class,
            '1.9.0.4' => Update246::class,
            '1.9.0.5' => Update247::class,
            '1.9.0.6' => Update248::class,
            '1.9.0.7' => Update249::class,
            '1.9.0.8' => Update250::class,
            '1.9.0.9' => Update251::class,
            '1.9.0.10' => Update252::class,
            '1.9.0.11' => Update253::class,
            '1.9.0.12' => Update254::class,
            '1.9.0.13' => Update255::class,
            '1.9.0.14' => Update256::class,
            '1.9.0.15' => Update257::class,
            '1.9.0.16' => Update258::class,
            '1.9.0.17' => Update259::class,
            '1.8.9' => Update189::class,
            '1.9.0' => Update190::class,
            '1.9.1' => Update191::class,
            '1.9.2' => Update192::class,
            '1.9.3' => Update193::class,
            '1.9.3.1' => Update260::class,
            '1.9.3.2' => Update261::class,
            '1.9.3.3' => Update262::class,
            '1.9.3.4' => Update263::class,
            '1.9.3.6' => Update265::class,
            '1.9.3.7' => Update266::class,
            '1.9.3.8' => Update267::class,
            '1.9.3.9' => Update268::class,
            '1.9.3.10' => Update269::class,
            '1.9.3.11' => Update270::class,
            '1.9.3.12' => Update271::class,
            '1.9.3.13' => Update272::class,
            '1.9.3.14' => Update273::class,
            '1.9.3.15' => Update274::class,
            '1.9.4' => Update275::class,
            '1.9.5' => Update276::class,
            '1.9.6' => Update277::class,
            '1.9.6.1' => Update278::class,
            '1.9.7' => Update279::class,
            '1.9.7.1' => Update280::class,
            '1.9.8' => Update281::class,
            '1.9.8.1' => Update282::class,
            '1.9.8.2' => Update283::class,
            '1.9.9' => Update199::class,
            '1.9.10' => Update284::class,
            '2.0.0' => Update285::class,
            '2.0.3' => Update286::class,
            '2.0.4' => Update287::class,
            '2.0.5' => Update288::class,
            '2.0.6' => Update289::class,
            '2.0.7' => Update290::class,
            '2.0.8' => Update291::class,
            '2.0.9' => Update292::class,
            '2.1.0' => Update293::class,
            '2.1.1' => Update294::class,
            '2.1.2' => Update295::class,
            '2.1.3' => Update296::class,
            '2.2.0' => Update297::class,
            '2.2.2' => Update298::class,
            '2.2.5' => Update299::class,
            '2.3.0' => Update300::class,
            '2.3.0.1' => Update301::class,
            '2.3.0.2' => Update302::class,
            // Add more versions as needed
        ];

        $frameworkUpgraded = getenv('FSPBX_LARAVEL_11_UPGRADE') === '1';
        $supervisorProgramsToRestart = $frameworkUpgraded
            ? ['reverb', 'fs-cdr-service', 'fs-esl-listener-emergency', 'fs-esl-listener-call-webhooks']
            : [];

        foreach ($updateSteps as $version => $updateClass) {
            if (version_compare($currentVersion, $version, '<')) {
                $this->info("Applying update steps for version $version...");
                // Create instance of the class and call the apply() method
                $updateInstance = app($updateClass);
                if (!$updateInstance->apply()) {
                    // If the update fails, stop further updates and exit with failure
                    $this->error("Update to version $version failed. Stopping further updates.");
                    exit(1);
                }

                if (method_exists($updateInstance, 'getSupervisorProgramsToRestart')) {
                    $supervisorProgramsToRestart = array_unique(array_merge(
                        $supervisorProgramsToRestart,
                        $updateInstance->getSupervisorProgramsToRestart()
                    ));
                }

                // If the update is successful, call the version:set command
                $this->call('version:set', ['version' => $version, '--force' => true]);
                $currentVersion = $version;
                $this->info("Version successfully updated to $version.");
            }
        }

        if (version_compare($currentVersion, $downloadedVersion, '<')) {
            // Call version:set to update the version to the latest one, even if no steps were needed
            $this->call('version:set', ['version' => $downloadedVersion, '--force' => true]);
            $this->info("Version successfully updated to $downloadedVersion.");
        }

        // Composer install
        if (! $frameworkUpgraded) {
            $this->executeCommand('composer install --no-interaction', 300);
        }

        // Let config:cache read the installed VERSION written to .env by version:set.
        // The updater may have inherited the previous version during the Laravel upgrade.
        $this->executeCommand('env -u VERSION php artisan config:cache');

        // Optional module updates, including a missing or unmatched Pro license, must not stop the core update.
        try {
            $moduleRefreshExitCode = $this->call('modules:refresh');
        } catch (\Throwable $exception) {
            $moduleRefreshExitCode = 1;
            $this->warn('Module refresh failed: '.$exception->getMessage());
        }

        if ($moduleRefreshExitCode !== 0) {
            $this->warn('Module refresh did not complete. Pro features were left unchanged. Continuing the application update. Retry with php artisan modules:refresh after resolving the warning.');
        }

        $this->executeCommand('php artisan route:cache');
        $this->executeCommand('php artisan queue:restart');
        $this->runArtisanCommand('horizon:terminate');

        //Seed the db
        $this->executeCommand('php artisan db:seed --force');

        $this->info("Seeding Templates...");
        // Run prov:templates:seed in a subprocess too
        $this->executeCommand('php artisan prov:templates:seed --no-interaction', 300);
        $this->executeCommand('php artisan email:templates:seed --no-interaction', 300);

        // Create storage link
        $this->runArtisanCommand('storage:link', ['--force' => true]);

        // Build this fork's frontend. The published package does not include local pages.
        $this->executeCommand('npm install');
        $this->executeCommand('npm run build', 900);

        // Output the current working directory
        $currentDirectory = $this->getCurrentDirectory();
        $this->info('Current working directory: ' . $currentDirectory);

        // Change ownership of the current directory
        $this->changeDirectoryOwnership($currentDirectory);

        $modulePrograms = app(\App\Services\ProFeaturesService::class)->getSupervisorProgramsToRestart();
        $supervisorProgramsToRestart = array_merge($supervisorProgramsToRestart, $modulePrograms);
        if (!empty($supervisorProgramsToRestart)) {
            $this->restartSupervisorPrograms($supervisorProgramsToRestart);
        }

        try {
            $toolSyncExitCode = $this->call('ai-agents:sync-provider-tools', [
                '--delay' => 300,
                '--reason' => 'app-update',
            ]);
        } catch (\Throwable $exception) {
            $toolSyncExitCode = 1;
            report($exception);
        }

        if ($toolSyncExitCode !== 0) {
            $this->warn('AI provider tool synchronization could not be queued. Use the Sync Tools action on the AI Agents page after the update.');
        }

        $this->info('Update completed successfully!');
    }

    private function platformRequirementsMet(): bool
    {
        $result = LaravelProcess::path(base_path())->run('composer check-platform-reqs --lock --no-interaction --format=json');
        if ($result->successful()) {
            return true;
        }

        $checks = json_decode($result->output(), true);
        $failures = collect($checks)->whereIn('status', ['failed', 'missing']);
        if ($failures->isEmpty()) {
            $this->error(trim($result->errorOutput()) ?: 'Composer could not check the platform requirements.');
        }

        foreach ($failures as $check) {
            $required = $check['failed_requirement'];
            $installed = $check['status'] === 'missing' ? 'missing' : "installed {$check['version']}";
            $this->error("{$required['source']} requires {$check['name']} {$required['constraint']} ({$installed}).");
        }

        return false;
    }

    protected function executeCommand($command, $timeout = 60, $failOnError = true)
    {
        $process = Process::fromShellCommandline($command);
        $process->setTimeout($timeout);

        if (Process::isTtySupported()) {
            $process->setTty(true);
        }

        $process->run(function ($type, $buffer) {
            if (Process::ERR === $type) {
                $this->error($buffer);
            } else {
                $this->output->write($buffer);
            }
        });

        if (!$process->isSuccessful()) {
            $this->error("Command '$command' failed.");

            if ($failOnError) {
                exit(1);
            }
        }
    }

    /**
     * Run artisan command with optional array of options.
     */
    protected function runArtisanCommand($command, array $options = [])
    {
        $exitCode = $this->call($command, $options);
        if ($exitCode !== 0) {
            $this->error("Artisan command '$command' failed.");
            exit(1);
        }
    }

    /**
     * Retrieve the current working directory
     */
    protected function getCurrentDirectory()
    {
        return getcwd();
    }

    /**
     * Change ownership of the specified directory to www-data:www-data.
     */
    protected function changeDirectoryOwnership($directory)
    {
        $this->info("Changing ownership of directory: $directory");

        // Execute the chown command
        $this->executeCommand("chown -R www-data:www-data $directory");
    }

    protected function restartSupervisorPrograms(array $programs): void
    {
        $programs = array_values(array_filter(array_unique($programs)));

        if (empty($programs)) {
            return;
        }

        try {
            $result = LaravelProcess::timeout(15)->run(['supervisorctl', 'status']);
        } catch (\Throwable $exception) {
            $this->warn('Could not read Supervisor status; continuing the update: '.$exception->getMessage());
            return;
        }

        // Status exits nonzero when any program is stopped. Use the individual
        // states so an intentionally disabled service does not affect others.
        preg_match_all(
            '/^(\S+)\s+(STOPPED|STARTING|RUNNING|BACKOFF|STOPPING|EXITED|FATAL|UNKNOWN)\b/m',
            $result->output(),
            $matches,
            PREG_SET_ORDER
        );
        $states = array_column($matches, 2, 1);

        if (empty($states) && $result->failed()) {
            $this->warn('Could not read Supervisor status; continuing the update: '.trim($result->errorOutput().' '.$result->output()));
            return;
        }

        $restartTargets = [];
        foreach ($programs as $program) {
            $group = str_ends_with($program, ':*') ? substr($program, 0, -2) : $program;
            $programStates = array_filter($states, fn ($name) => $name === $program || str_starts_with($name, $group.':'), ARRAY_FILTER_USE_KEY);

            if (empty($programStates)) {
                $this->info("Skipping Supervisor program {$program}: not configured.");
                continue;
            }

            foreach ($programStates as $name => $state) {
                if ($state === 'RUNNING') {
                    $restartTargets[$name] = true;
                } else {
                    $this->info("Skipping Supervisor program {$name}: {$state}.");
                }
            }
        }

        // Restart each running process separately, including group members, so
        // stopped siblings stay stopped and a failure cannot block the update.
        foreach (array_keys($restartTargets) as $program) {
            $this->info("Restarting Supervisor program: {$program}");

            try {
                $result = LaravelProcess::timeout(150)->run(['supervisorctl', 'restart', $program], function (string $type, string $output) {
                    $this->output->write($output);
                });

                if ($result->failed()) {
                    $this->warn("Could not restart Supervisor program {$program}; continuing the update. Retry: supervisorctl restart {$program}");
                }
            } catch (\Throwable $exception) {
                $this->warn("Could not restart Supervisor program {$program}; continuing the update: ".$exception->getMessage().". Retry: supervisorctl restart {$program}");
            }
        }
    }
}
