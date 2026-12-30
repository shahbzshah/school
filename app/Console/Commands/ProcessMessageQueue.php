<?php

namespace App\Console\Commands;

use App\Services\Messaging\MessageService;
use Illuminate\Console\Command;

class ProcessMessageQueue extends Command
{
    protected $signature = 'messages:process {--school= : Only retry messages for this school id}';

    protected $description = 'Retry failed and throttled school messages that are due';

    public function handle(MessageService $messages): int
    {
        $schoolId = $this->option('school');
        $processed = $messages->processDue($schoolId ? (int) $schoolId : null);

        $this->info('Message retry queue processed: '.$processed.' row(s).');

        return self::SUCCESS;
    }
}
