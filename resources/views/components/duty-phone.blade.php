@props(['class' => ''])
@php
try {
    $dutyData = app(\App\Services\DutyRosterService::class)->getDuty();
} catch (\Throwable $e) {
    \Illuminate\Support\Facades\Log::warning('DutyRosterService unavailable in duty-phone', ['message' => $e->getMessage()]);
    $dutyData = ['phone' => null, 'phone_href' => null];
}
@endphp

@if(!empty($dutyData['phone']) && !empty($dutyData['phone_href']))
<a href="{{ $dutyData['phone_href'] }}" {{ $attributes->merge(['class' => $class]) }}>{{ $dutyData['phone'] }}</a>
@endif


