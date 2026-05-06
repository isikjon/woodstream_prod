<?php

namespace App\Filament\Resources\DutyScheduleResource\Pages;

use App\Filament\Resources\DutyScheduleResource;
use App\Models\DutyManagerSchedule;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class EditDutySchedule extends EditRecord
{
    protected static string $resource = DutyScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->after(fn () => $this->clearDutyManagerCache()),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->is_current) {
            DutyManagerSchedule::where('id', '<>', $this->record->id)->update(['is_current' => false]);
        }
        
        $this->clearDutyManagerCache();
    }

    protected function clearDutyManagerCache(): void
    {
        $dates = [now()->format('Y-m-d')];
        
        if ($this->record && $this->record->duty_date) {
            $recordDate = $this->record->duty_date instanceof Carbon 
                ? $this->record->duty_date->format('Y-m-d') 
                : (string) $this->record->duty_date;
            $dates[] = $recordDate;
        }
        
        foreach (array_unique($dates) as $date) {
            Cache::forget('duty_manager_phone_' . $date);
            Cache::forget('duty_manager_contacts_' . $date);
            Cache::forget('duty_manager_whatsapp_' . $date);
            Cache::forget('duty_manager_payload_' . $date);
        }
        
        Cache::forget('duty_manager_options');
        Cache::forget('duty_manager_snapshot_last');
    }
}
