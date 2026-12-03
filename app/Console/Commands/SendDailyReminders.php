<?php

namespace App\Console\Commands;

use App\Services\Support\DailyReminders;
use Illuminate\Console\Command;

/**
 * BR-22, TRD §13.3: the single daily pass of passive reminders. The schedule in
 * routes/console.php runs it at 07:00 Asia/Jakarta; the service owns the
 * `last_reminded_at` bookkeeping.
 */
class SendDailyReminders extends Command
{
    protected $signature = 'app:send-daily-reminders';

    protected $description = 'Send the daily passive reminders and build the stuck lists (BR-22)';

    public function handle(DailyReminders $reminders): int
    {
        $counts = $reminders->run();

        $this->info(sprintf(
            'Pengingat harian: %d guru, %d step eksternal, %d jendela industri, %d pengingat tautan, %d digest macet.',
            $counts['guidance'],
            $counts['external'],
            $counts['industry_window'],
            $counts['industry_link'],
            $counts['flow'],
        ));

        return self::SUCCESS;
    }
}
