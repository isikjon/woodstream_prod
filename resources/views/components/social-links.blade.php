@props(['class' => ''])

@php
try {
    $dutyData = app(\App\Services\DutyRosterService::class)->getDuty();
    $urls = [
        'telegram' => $dutyData['telegram_link'] ?? '#',
        'vk' => 'https://vk.com/club87567029',
    ];
} catch (\Throwable $e) {
    \Illuminate\Support\Facades\Log::warning('DutyRosterService unavailable in social-links', ['message' => $e->getMessage()]);
    $urls = [
        'telegram' => '#',
        'vk' => 'https://vk.com/club87567029',
    ];
}
@endphp

@if($class === 'header__socials-links')
    <a href="{{ $urls['telegram'] }}" class="header__social header__social--telegram" aria-label="telegram">
        <img src="{{ asset('images/icons/telegram.svg') }}" alt="">
    </a>
    <a href="{{ $urls['vk'] }}" class="header__social header__social--vk" aria-label="vk">
        <img src="{{ asset('images/icons/vk.svg') }}" alt="">
    </a>
@elseif($class === 'footer-socials')
    <a href="{{ $urls['telegram'] }}" class="footer-socials__item footer-socials__item--telegram" aria-label="telegram">
        <img src="{{ asset('images/icons/telegram.svg') }}" alt="">
    </a>
    <a href="{{ $urls['vk'] }}" class="footer-socials__item footer-socials__item--vk" aria-label="vk">
        <img src="{{ asset('images/icons/vk.svg') }}" alt="">
    </a>
@elseif($class === 'header-menu__socials')
    <a href="{{ $urls['telegram'] }}" class="header-menu__contacts-link" aria-label="telegram">
        <img src="{{ asset('images/icons/telegram.svg') }}" alt="">
    </a>
    <a href="{{ $urls['vk'] }}" class="header-menu__contacts-link" aria-label="vk">
        <img src="{{ asset('images/icons/vk.svg') }}" alt="">
    </a>
@else
    <div class="social-links {{ $class }}">
        <a href="{{ $urls['telegram'] }}" class="social-links__item social-links__item--telegram" aria-label="telegram">
            <img src="{{ asset('images/icons/telegram.svg') }}" alt="">
        </a>
        <a href="{{ $urls['vk'] }}" class="social-links__item social-links__item--vk" aria-label="vk">
            <img src="{{ asset('images/icons/vk.svg') }}" alt="">
        </a>
    </div>
@endif
