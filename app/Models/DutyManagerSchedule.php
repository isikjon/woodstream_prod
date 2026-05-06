<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DutyManagerSchedule extends Model
{
    protected $table = 'duty_manager_schedules';
    
    protected $connection = 'production';
    
    protected $fillable = [
        'duty_date',
        'duty_manager_id',
        'is_current'
    ];

    protected $casts = [
        'duty_date' => 'date',
        'is_current' => 'boolean'
    ];

    public function dutyManager(): BelongsTo
    {
        return $this->belongsTo(DutyManager::class);
    }

    public function scopeCurrent($query)
    {
        return $query->where('is_current', 1);
    }

    public function scopeByDate($query, $date)
    {
        return $query->where('duty_date', $date);
    }

    public static function getTodayDuty()
    {
        return self::where('duty_date', now()->toDateString())
            ->with('dutyManager')
            ->first();
    }
}

