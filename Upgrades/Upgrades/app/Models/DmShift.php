<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DmShift extends Model
{
    protected $table = 'dm_shifts';

    protected $fillable = ['name', 'start_time', 'end_time', 'days', 'status'];

    protected $appends = ['is_running_now'];

    protected $casts = [
        'days' => 'array',
        'status' => 'integer',
    ];

    public function getIsRunningNowAttribute(): bool
    {
        return $this->isRunningNow();
    }

    public function deliveryMen(): HasMany
    {
        return $this->hasMany(DeliveryMan::class, 'shift_id');
    }

    /**
     * True when the shift is active and the current time (app timezone, which follows the
     * business timezone setting) falls inside its window. An end time earlier than the start
     * time is an overnight shift: it belongs to the weekday it STARTED on and runs past midnight.
     */
    public function isRunningNow(?\Carbon\CarbonInterface $at = null): bool
    {
        if (! $this->status) {
            return false;
        }

        $now = $at ?? now();
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);
        $current = $now->format('H:i');
        $days = array_map('intval', $this->days ?? []);

        $allowed = fn (int $weekday) => $days === [] || in_array($weekday, $days, true);
        $today = (int) $now->dayOfWeek;

        if ($start === $end) {
            return $allowed($today);
        }

        if ($start < $end) {
            return $allowed($today) && $current >= $start && $current < $end;
        }

        // overnight window
        if ($current >= $start) {
            return $allowed($today);
        }

        return $current < $end && $allowed(($today + 6) % 7);
    }

    /** Ids of all active shifts running right now. */
    public static function runningIds(): array
    {
        return static::where('status', 1)->get()
            ->filter(fn (self $shift) => $shift->isRunningNow())
            ->pluck('id')->all();
    }
}
