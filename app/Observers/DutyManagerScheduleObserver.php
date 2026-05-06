<?php

namespace App\Observers;

use App\Models\DutyManagerSchedule;
use App\Services\DutyRosterService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DutyManagerScheduleObserver
{
    public function created(DutyManagerSchedule $schedule): void
    {
        $this->log('created', $schedule);
        $this->clearCache($schedule);
    }

    public function updated(DutyManagerSchedule $schedule): void
    {
        $this->log('updated', $schedule);
        $this->clearCache($schedule);
    }

    public function deleted(DutyManagerSchedule $schedule): void
    {
        $this->log('deleted', $schedule);
        $this->clearCache($schedule);
    }

    protected function clearCache(DutyManagerSchedule $schedule): void
    {
        $dates = [now()->toDateString()];

        if ($schedule->duty_date) {
            $dates[] = $schedule->duty_date instanceof Carbon
                ? $schedule->duty_date->toDateString()
                : (string) $schedule->duty_date;
        }

        app(DutyRosterService::class)->clearCache(array_unique($dates));
    }

    protected function log(string $action, DutyManagerSchedule $schedule): void
    {
        Log::channel('duty')->info("duty.observer.{$action}", [
            'id' => $schedule->id,
            'date' => $schedule->duty_date instanceof Carbon
                ? $schedule->duty_date->toDateString()
                : $schedule->duty_date,
            'manager_id' => $schedule->duty_manager_id,
            'ts' => now()->toIso8601String(),
        ]);
    }
}
