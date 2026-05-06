<?php

namespace App\Observers;

use App\Models\DutyManager;
use App\Models\Manager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ManagerObserver
{
    public function saved(Manager $manager): void
    {
        $record = DutyManager::query()->where('name', $manager->name)->first();

        $data = [
            'name' => $manager->name,
            'phone' => $manager->phone,
            'whatsapp' => $manager->whatsapp ?: $manager->phone,
            'instagram' => $manager->instagram,
            'telegram' => $manager->telegram,
            'is_active' => (bool) $manager->is_active,
            'order' => $manager->order ?? 0,
        ];

        if ($record) {
            $record->update($data);
            $this->log('synced_existing', $manager, $record);
        } else {
            $newRecord = DutyManager::query()->create($data);
            $this->log('created_new', $manager, $newRecord);
        }

        $this->clearCaches();
    }

    public function deleted(Manager $manager): void
    {
        DutyManager::query()
            ->where('name', $manager->name)
            ->update(['is_active' => false]);

        $this->log('deactivated', $manager);
        $this->clearCaches();
    }

    protected function clearCaches(): void
    {
        $date = now()->format('Y-m-d');

        Cache::forget('duty_manager_phone_' . $date);
        Cache::forget('duty_manager_contacts_' . $date);
        Cache::forget('duty_manager_whatsapp_' . $date);
        Cache::forget('duty_manager_payload_' . $date);
        Cache::forget('duty_socials_' . $date);
        Cache::forget('duty_contacts_' . $date);
        Cache::forget('duty_manager_options');
        Cache::forget('duty_manager_snapshot_last');
    }

    protected function log(string $action, Manager $manager, ?DutyManager $dutyManager = null): void
    {
        Log::channel('duty')->info("duty.observer.manager.{$action}", [
            'manager_id' => $manager->id,
            'manager_name' => $manager->name,
            'duty_manager_id' => $dutyManager?->id,
            'is_active' => $manager->is_active,
            'order' => $manager->order,
            'timestamp' => now()->toIso8601String()
        ]);
    }
}
