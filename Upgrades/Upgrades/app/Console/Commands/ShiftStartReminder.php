<?php

namespace App\Console\Commands;

use App\Library\Notification as FirebaseNotification;
use App\Models\DeliveryMan;
use App\Models\DmShift;
use Illuminate\Console\Command;

class ShiftStartReminder extends Command
{
    protected $signature   = 'shift:start-reminder';
    protected $description = 'Send FCM push to deliverymen whose shift starts in ~15 minutes';

    public function handle(): void
    {
        $now = now();
        // Target window: shifts starting 14–16 minutes from now
        $windowStart = $now->copy()->addMinutes(14)->format('H:i');
        $windowEnd   = $now->copy()->addMinutes(16)->format('H:i');

        $shifts = DmShift::where('status', 1)
            ->whereBetween('start_time', [$windowStart . ':00', $windowEnd . ':59'])
            ->get();

        foreach ($shifts as $shift) {
            $dms = DeliveryMan::where('shift_id', $shift->id)
                ->where('status', 1)
                ->whereNotNull('fcm_token')
                ->get(['id', 'fcm_token', 'f_name']);

            foreach ($dms as $dm) {
                try {
                    FirebaseNotification::sendDeviceNotification(
                        $dm->fcm_token,
                        'Shift Starting Soon',
                        'Your shift "' . $shift->name . '" starts at ' . substr($shift->start_time, 0, 5) . '. Please get ready!',
                        'shift_reminder',
                        null,
                        null,
                        'shift_reminder'
                    );
                } catch (\Throwable $e) {
                    // skip failed tokens silently
                }
            }
        }

        $this->info('Shift start reminders sent.');
    }
}
