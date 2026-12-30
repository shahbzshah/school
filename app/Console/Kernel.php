<?php

namespace App\Console;

use App\Console\Commands\QrcodeAttendnceAbsenseCommand;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use Illuminate\Support\Facades\Storage;
use Modules\Lead\Console\ReminderLead;
use Modules\University\Console\PaymentReminder;

class Kernel extends ConsoleKernel
{
    /**
     * The Artisan commands provided by your application.
     *
     * @var array
     */
    protected $commands = [
        Commands\DemoCron::class,
        QrcodeAttendnceAbsenseCommand::class,
    ];

    protected $PurchaseVerificationMiddleware = [
        'purchaseVerification' => \App\Http\Middleware\PurchaseVerification::class,
    ];

    public function __construct(Application $application, Dispatcher $dispatcher)
    {
        parent::__construct($application, $dispatcher);
        // if (moduleStatusCheck("Lead")) {
        //     $this->commands = array_merge($this->commands, [ReminderLead::class]);
        // }
        // if (moduleStatusCheck("University")) {
        //     $this->commands = array_merge($this->commands, [PaymentReminder::class]);
        // }

    }

    //    protected $middleware = [
    //     \App\http\Middleware\CustomerMiddleware::class,
    // ];

    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {

        if (config('app.app_sync') && Storage::exists('.app_resetting')) {
            $schedule->command('reset:application')->everySixHours()->withoutOverlapping();
        } else {
            $schedule->command('absent_notification:sms')->everyMinute()->withoutOverlapping(10);
            $schedule->command('messages:process')->everyMinute()->withoutOverlapping(10);
            if (moduleStatusCheck('Lead') === true) {
                $schedule->command('lead:reminder')->everyTenMinutes()->withoutOverlapping();
            }

            if (moduleStatusCheck('University') === true) {
                $schedule->command('payment:reminder')->everyTenMinutes()->withoutOverlapping();
            }

            if (moduleStatusCheck('QRCodeAttendance') === true) {
                $schedule->command('qrcode:attendance')->everyOddHour()->withoutOverlapping();
            }

            if (is_file(base_path('Modules/GoogleDrive/Console/Commands/BackupDatabaseCommand.php'))) {
                $schedule->command('backup:database')->dailyAt('02:00');
            }
            if (is_file(base_path('Modules/GoogleDrive/Console/Commands/BackupFileCommand.php'))) {
                $schedule->command('backup:backup_file')->dailyAt('02:30');
            }

        }
    }

    /**
     * Register the commands for the application.

     *
     * @return void
     */
    protected function commands()
    {
        // Optional module commands: only register when the module files exist.
        foreach ([
            \Modules\GoogleDrive\Console\Commands\BackupDatabaseCommand::class,
            \Modules\GoogleDrive\Console\Commands\BackupFileCommand::class,
        ] as $command) {
            $relative = str_replace('\\', '/', $command);
            $relative = preg_replace('#^Modules/#', '', $relative);

            if (is_file(base_path('Modules/'.$relative.'.php')) && class_exists($command)) {
                $this->commands[] = $command;
            }
        }

        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
