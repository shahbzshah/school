<?php

namespace App\Console\Commands;

use App\Models\InfixModuleManager;
use App\Models\SmSchool;
use App\Support\PermissionSync;
use App\Support\RolePermissionFileSync;
use Database\Seeders\SystemDataSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Nwidart\Modules\Facades\Module;
use RuntimeException;
use Throwable;
use App\Traits\SendsSlackNotification;

class ResetApplicationCommand extends Command
{
    use SendsSlackNotification;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'reset:application';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset application to default state';

    protected $modules = [
        'Zoom',
        'ParentRegistration',
        'RazorPay',
        'Jitsi',
        'XenditPayment',
        'KhaltiPayment',
        'Raudhahpay',
        'InfixBiometrics',
        'Gmeet',
        'PhonePay',
        'AiContent',
        'WhatsappSupport',
        'Certificate',
        'InAppLiveClass',
        'MercadoPago',
        'BBB',
        'QRCodeAttendance',
        'Lms'
        
    ];

    protected string $currentStep = '';

    protected bool $maintenanceMode = false;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $startTime = now();

        $this->currentStep = 'Start reset command';
        $this->info('========================================');
        $this->info(' Application Reset Started');
        $this->info('========================================');
        $this->line('Started at: '.$startTime->toDateTimeString());
        $this->newLine();

        try {
            $this->runStep('Notify reset started', function (): void {
                $this->notifyResetStarted();
            });

            $this->runStep('Putting application into maintenance mode', function (): void {
                $this->runArtisanCommand('down');
                $this->maintenanceMode = true;
            });

            $this->runStep('Creating application reset marker files', function (): void {
                $this->createAppResetFile();
            });

            $this->runStep('Deactivating activated modules', function (): void {
                $this->deativateActivatedModule();
            });

            $this->runStep('Clearing caches before fresh migration', function (): void {
                $this->runArtisanCommand('optimize:clear');
            });

            $this->runStep('Running fresh database migration', function (): void {
                $this->runArtisanCommand('migrate:fresh', ['--force' => true]);
            });

             $this->runStep('System Data Seeding', function (): void {
                $this->systemDataSeed();
            });

            $this->runStep('Activating modules', function (): void {
                $this->moduleAcivate();
            });

            $this->runStep('Seeding database', function (): void {
                $this->dbSeed();
            });

            $this->runStep('Clearing caches after seeding', function (): void {
                $this->runArtisanCommand('optimize:clear');
            });

            $this->runStep('Clearing log files', function (): void {
                $this->runArtisanCommand('clear:log-files');
            });

            $this->runStep('Generating new application key', function (): void {
                $this->generateNewKey();
            });

            $this->runStep('Deleting application reset marker files', function (): void {
                $this->deleteAppResetFile();
            });

            $this->runStep('Bringing application out of maintenance mode', function (): void {
                $this->runArtisanCommand('up');
                $this->maintenanceMode = false;
            });

            $endTime = now();

            $this->runStep('Notify reset completed', function () use ($startTime, $endTime): void {
                $this->notifyResetCompleted(
                    $startTime->toDateTimeString(),
                    $endTime->toDateTimeString()
                );
            });

            $this->newLine();
            $this->info('========================================');
            $this->info(' Application Reset Completed Successfully');
            $this->info('========================================');
            $this->line('Completed at: '.$endTime->toDateTimeString());

            return 0;
        } catch (Throwable $e) {
            $this->newLine();
            $this->error('========================================');
            $this->error(' Application Reset Failed');
            $this->error('========================================');
            $this->error('Failed step: '.$this->currentStep);

            $exception = $e;
            $level = 0;
            while ($exception) {
                $prefix = $level === 0 ? 'Error' : 'Previous error';
                $this->error($prefix.': '.get_class($exception).': '.$exception->getMessage());
                $exception = $exception->getPrevious();
                $level++;
            }

            Log::error('Application reset failed at step ['.$this->currentStep.']: '.$e->getMessage(), [
                'exception' => $e,
            ]);

            try {
                $this->notifyResetFailed($e->getMessage(), $startTime->toDateTimeString());
            } catch (Throwable $notifyException) {
                Log::warning('Failed to send reset failure notification: '.$notifyException->getMessage());
            }

            if ($this->maintenanceMode) {
                $this->warn('Restoring application from maintenance mode...');

                try {
                    $this->runArtisanCommand('up');
                    $this->maintenanceMode = false;
                    $this->info('Application restored from maintenance mode.');
                } catch (Throwable $restoreException) {
                    $this->error('Failed to restore application from maintenance mode: '.$restoreException->getMessage());
                    Log::error('Failed to restore application from maintenance mode: '.$restoreException->getMessage(), [
                        'exception' => $restoreException,
                    ]);
                }
            }

            try {
                if (Storage::exists('.app_resetting') || Storage::exists('.reset_log')) {
                    $this->deleteAppResetFile();
                }
            } catch (Throwable $cleanupException) {
                $this->error('Failed to delete reset marker files: '.$cleanupException->getMessage());
            }

            $this->error('Reset command stopped due to the error above.');

            return 1;
        }
    }

    protected function runStep(string $step, callable $callback): void
    {
        $this->currentStep = $step;
        $this->line('[STEP] '.$step.' ...');
        $startedAt = microtime(true);

        $callback();

        $duration = number_format(microtime(true) - $startedAt, 2);
        $this->info('[OK] '.$step.' ('.$duration.'s)');
        $this->newLine();
    }

    protected function runArtisanCommand(string $command, array $parameters = []): void
    {
        $this->line('  -> Running artisan command: '.$command.(empty($parameters) ? '' : ' '.json_encode($parameters)));

        $exitCode = $this->call($command, $parameters);

        if ($exitCode !== 0) {
            throw new RuntimeException("Artisan command [{$command}] failed with exit code {$exitCode}.");
        }

        $this->line('  -> Artisan command completed: '.$command);
    }

    public function createAppResetFile(): void
    {
        $this->line('  -> Writing .app_resetting and .reset_log');

        if (! Storage::put('.app_resetting', '')) {
            throw new RuntimeException('Unable to create .app_resetting marker file.');
        }

        if (! Storage::put('.reset_log', now()->toDateTimeString())) {
            throw new RuntimeException('Unable to create .reset_log marker file.');
        }

        $this->line('  -> Marker files created');
    }

    protected function deleteAppResetFile()
    {
        $this->line('  -> Deleting .app_resetting and .reset_log');

        if (Storage::exists('.app_resetting') && ! Storage::delete('.app_resetting')) {
            throw new RuntimeException('Unable to delete .app_resetting marker file.');
        }

        if (Storage::exists('.reset_log') && ! Storage::delete('.reset_log')) {
            throw new RuntimeException('Unable to delete .reset_log marker file.');
        }

        $this->line('  -> Marker files deleted');
    }

    protected function generateNewKey()
    {
        $this->runArtisanCommand('key:generate', ['--force' => true]);
    }

    protected function getModulesList(): array
    {
        // Saas is intentionally not auto-activated: the old check used
        // Module::find('Saas'), which is truthy even when the module is
        // disabled, so every reset enabled Saas unexpectedly.
        return $this->modules;
    }

    protected function deativateActivatedModule()
    {
        foreach ($this->getModulesList() as $module) {
            $this->line('  -> Disabling module: '.$module);

            $m = Module::find($module);
            if ($m) {
                $m->disable();
                $this->line('     Module disabled: '.$module);
            } else {
                $this->line('     Module not found, skipping: '.$module);
            }
        }
    }

    protected function moduleAcivate()
    {
        foreach ($this->getModulesList() as $data) {
            $this->line('  -> Activating module: '.$data);

            $module = InfixModuleManager::where('name', $data)->first();
            if ($module) {
                $module->purchase_code = 986532741;
                $module->save();
                $this->line('     Purchase code updated for module: '.$data);
            }

            config(['app.app_sync' => false]);

            try {
                $controller = new \App\Http\Controllers\Admin\SystemSettings\SmAddOnsController();
                $response = $controller->moduleAddOnsEnable($data);
            } finally {
                config(['app.app_sync' => true]);
            }

            if ($response instanceof \Illuminate\Http\JsonResponse) {
                $payload = $response->getData(true);

                if ($response->getStatusCode() >= 400 || isset($payload['error'])) {
                    throw new RuntimeException('Module activation failed for '.$data.': '.($payload['error'] ?? 'HTTP '.$response->getStatusCode()));
                }

                if (($payload['data'] ?? null) === 'disable') {
                    throw new RuntimeException('Module activation failed for '.$data.': module was disabled instead of enabled.');
                }
            }

            $this->line('     Module activated: '.$data);
        }
    }

    protected function systemDataSeed(): void
    {
        $this->line('  -> Running SystemDataSeeder');
        $this->runArtisanCommand('db:seed', [
            '--class' => SystemDataSeeder::class,
            '--force' => true,
        ]);
    }

    protected function dbSeed(): void
    {
        // System/reference data was moved out of create-table migrations and
        // is normally restored by AppLifecycle/SchoolInstaller. A reset does
        // not run the installer lifecycle, so run the same idempotent seeder
        // explicitly after all module migrations have completed.
       
        $this->line('  -> Running default DatabaseSeeder');
        $this->runArtisanCommand('db:seed', ['--force' => true]);

        if (moduleStatusCheck('Lms') || Module::find('Lms')) {
            $this->line('  -> Running Lms module seeder');
            $this->runArtisanCommand('module:seed', ['module' => 'Lms', '--force' => true]);
        }
        // if (moduleStatusCheck('Saas') || Module::find('Saas')) {
        //     $this->line('  -> Running Saas module seeder');
        //     $this->runArtisanCommand('module:seed', ['module' => 'Saas', '--force' => true]);
        // }
        if (moduleStatusCheck('QRCodeAttendance') || Module::find('QRCodeAttendance')) {
            $this->line('  -> Running QRCodeAttendance module seeder');
            $this->runArtisanCommand('module:seed', ['module' => 'QRCodeAttendance', '--force' => true]);
        }

        $this->line('  -> Seeding installer data');
        $this->seedInstallerData();
    }

    /**
     * Restore the post-install data normally applied by AppLifecycle and
     * SchoolInstaller after the system seed has completed.
     */
    protected function seedInstallerData(): void
    {
        $schoolIds = SmSchool::withoutGlobalScopes()
            ->orderBy('id')
            ->pluck('id');

        foreach ($schoolIds as $schoolId) {
            $schoolId = (int) $schoolId;
            $this->line('  -> Seeding installer data for school: '.$schoolId);

            $stats = PermissionSync::seedDefaults(null, $schoolId);
            if (! empty($stats['errors'])) {
                throw new RuntimeException('PermissionSync failed for school '.$schoolId.': '.implode('; ', $stats['errors']));
            }
            $this->line('     Permissions synced for school: '.$schoolId);

            $roleStats = RolePermissionFileSync::assign($schoolId);
            foreach ($roleStats as $roleId => $roleStat) {
                if (! empty($roleStat['error'])) {
                    throw new RuntimeException('RolePermissionFileSync failed for school '.$schoolId.' role '.$roleId.': '.$roleStat['error']);
                }
            }
            $this->line('     Role permissions assigned for school: '.$schoolId);

            if (moduleStatusCheck('Branch')
                && class_exists(\Modules\Branch\Entities\Branch::class)) {
                \Modules\Branch\Entities\Branch::ensureDefaultForSchool($schoolId);
                $this->line('     Default branch ensured for school: '.$schoolId);
            }
        }
    }
}
