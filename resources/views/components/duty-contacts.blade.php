@php
try {
    $dutyData = app(\App\Services\DutyRosterService::class)->getDuty();
} catch (\Throwable $e) {
    \Illuminate\Support\Facades\Log::warning('DutyRosterService unavailable in duty-contacts', ['message' => $e->getMessage()]);
    $dutyData = [];
}
@endphp

