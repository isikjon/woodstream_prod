@php
try {
    $duty = app(\App\Services\DutyRosterService::class)->getDuty();
    $dutyData = [
        'vk_link' => $duty['vk_link'] ?? null,
        'telegram_link' => $duty['telegram_link'] ?? null,
        'phone_href' => $duty['phone_href'] ?? null,
    ];
} catch (\Throwable $e) {
    \Log::warning('DutyRosterService unavailable in duty-float buttons', ['message' => $e->getMessage()]);
    $dutyData = ['vk_link' => null, 'telegram_link' => null, 'phone_href' => null];
}
$hasTelegram = !empty($dutyData['telegram_link']);
$hasVk = !empty($dutyData['vk_link']);
$hasPhone = !empty($dutyData['phone_href']);
$showStack = true;
@endphp

@if($showStack)
<div class="duty-float-stack" id="duty-float-stack" role="group" aria-label="Контакты и чат">

    {{-- 1. Кнопка-переключатель (в самом низу) --}}
    <button type="button" class="duty-float duty-float--main duty-float--toggle" id="duty-float-toggle-btn" aria-label="Мессенджеры и связь">
        {{-- Иконка Сообщения (по умолчанию) --}}
        <svg class="icon-msg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="28" height="28">
            <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
        </svg>
        {{-- Иконка Закрыть --}}
        <svg class="icon-close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" width="28" height="28" style="display: none;">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
    </button>

    {{-- 2. Список мессенджеров (в середине) --}}
    <div class="duty-float-items">
        {{-- Внутренний чат --}}
        <button type="button"
            class="duty-float duty-float--item duty-float--chat-internal"
            id="duty-chat-open-btn"
            aria-label="Открыть внутренний чат" title="Чат на сайте">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
            </svg>
        </button>

        @if($hasTelegram)
        <a href="{{ $dutyData['telegram_link'] }}"
           class="duty-float duty-float--item duty-float--telegram"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Написать в Telegram" title="Telegram">
            <img src="{{ asset('images/icons/telegram-white.svg') }}" alt="Telegram" width="24" height="20">
        </a>
        @endif

        @if($hasVk)
        <a href="{{ $dutyData['vk_link'] }}"
           class="duty-float duty-float--item duty-float--vk"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Написать ВКонтакте" title="ВКонтакте">
            <img src="https://ontabs.com/uploads/images/1229/vkontakte-dlya-android-256.png" alt="VK" width="46" height="46" style="border-radius:100%;object-fit:cover;">
        </a>
        @endif
    </div>

    {{-- 3. Телефон (всегда сверху) --}}
    @if($hasPhone)
    <a href="{{ $dutyData['phone_href'] }}"
       class="duty-float duty-float--phone"
       id="duty-float-phone"
       aria-label="Позвонить дежурному менеджеру" title="Позвонить">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="26" height="26">
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
        </svg>
    </a>
    @endif
</div>

</div>

<style>
.duty-float-stack {
    position: fixed;
    right: 40px;
    bottom: 40px;
    z-index: 9999;
    display: flex;
    flex-direction: column-reverse; /* Телефон будет вверху, кнопка-тоггл внизу */
    align-items: center;
    gap: 12px;
}

.duty-float {
    width: 60px;
    height: 60px;
    border-radius: 100%;
    border: none;
    cursor: pointer;
    box-shadow: 2px 2px 10px rgba(0, 0, 0, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
    padding: 0;
    flex-shrink: 0;
    text-decoration: none;
}

.duty-float:hover {
    transform: scale(1.08);
    box-shadow: 2px 4px 16px rgba(0, 0, 0, 0.35);
}

.duty-float--phone {
    background: #4CAF50;
    color: #fff;
    animation: duty-float-pulse-phone 2.4s ease-in-out infinite;
    z-index: 10;
}

@keyframes duty-float-pulse-phone {
    0%, 100% { box-shadow: 2px 2px 10px rgba(0,0,0,0.25), 0 0 0 0 rgba(76, 175, 80, 0.45); }
    50%       { box-shadow: 2px 2px 10px rgba(0,0,0,0.25), 0 0 0 12px rgba(76, 175, 80, 0); }
}

.duty-float-expandable {
    display: contents; /* Позволяем дочерним элементам быть частью основного flex-стека */
}

.duty-float-items {
    display: flex;
    flex-direction: column-reverse; /* Порядок мессенджеров внутри списка */
    gap: 12px;
    height: 0;
    overflow: hidden;
    opacity: 0;
    visibility: hidden;
    transform: translateY(10px);
    transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    pointer-events: none;
    margin: 0; /* Убираем лишние отступы */
}

.is-expanded .duty-float-items {
    height: auto;
    margin: 12px 0; /* Отступы когда раскрыто */
    opacity: 1;
    visibility: visible;
    transform: translateY(0);
    pointer-events: auto;
}

.duty-float--main {
    background: linear-gradient(135deg, #1976D2, #1565C0);
    color: #fff;
    animation: duty-float-pulse-chat 2.4s ease-in-out infinite;
    z-index: 2;
    transition: all 0.3s ease;
}

.is-expanded .duty-float--main {
    background: #546E7A;
}

.duty-float--item {
    width: 46px;
    height: 46px;
    box-shadow: 1px 1px 6px rgba(0, 0, 0, 0.2);
}

.duty-float--chat-internal {
    background: #607D8B;
    color: #fff;
}

.duty-float--telegram {
    background: #2AABEE;
}

.duty-float--vk {
    background: #fff;
}

@keyframes duty-float-pulse-chat {
    0%, 100% { box-shadow: 2px 2px 10px rgba(0,0,0,0.25), 0 0 0 0 rgba(21, 101, 192, 0.45); }
    50%       { box-shadow: 2px 2px 10px rgba(0,0,0,0.25), 0 0 0 12px rgba(21, 101, 192, 0); }
}

.chat-widget__toggle {
    display: none !important;
}

@media screen and (max-width: 768px) {
    .duty-float-stack {
        right: 20px;
        bottom: 20px;
        gap: 10px;
    }
    .duty-float {
        width: 50px;
        height: 50px;
    }
    .duty-float--item {
        width: 44px;
        height: 44px;
    }
    .duty-float-items {
        bottom: 60px;
    }
}
</style>

<script>
(function () {
    var btn = document.getElementById('duty-chat-open-btn');
    if (!btn) return;

    function openChat() {
        var toggle = document.getElementById('chat-toggle');
        if (toggle) {
            toggle.click();
            return;
        }
        var widget = document.getElementById('chat-widget');
        var win = document.getElementById('chat-window');
        if (widget) widget.style.display = 'block';
        if (win) win.style.display = 'flex';
    }

    btn.addEventListener('click', openChat);

    // Переносим бейдж непрочитанных сообщений на нашу кнопку
    var origBadge = document.getElementById('chat-badge');
    if (origBadge) {
        var ourBadge = document.createElement('span');
        ourBadge.id = 'duty-chat-badge';
        ourBadge.style.cssText = [
            'position:absolute', 'top:-4px', 'right:-4px',
            'background:#e53935', 'color:#fff',
            'border-radius:50%', 'width:18px', 'height:18px',
            'font-size:11px', 'font-weight:700',
            'display:none', 'align-items:center', 'justify-content:center',
            'line-height:18px', 'text-align:center', 'z-index:10',
        ].join(';');
        var toggleBtn = document.querySelector('.duty-float--toggle');
        if (toggleBtn) {
            toggleBtn.style.position = 'relative';
            toggleBtn.appendChild(ourBadge);
        }

        // Слушаем изменения оригинального бейджа через MutationObserver
        new MutationObserver(function () {
            var visible = origBadge.style.display !== 'none' && origBadge.textContent !== '0';
            ourBadge.textContent = origBadge.textContent;
            ourBadge.style.display = visible ? 'flex' : 'none';
        }).observe(origBadge, { attributes: true, childList: true, subtree: true, characterData: true });
    }

    // Обработка клика на саму кнопку
    const stack = document.getElementById('duty-float-stack');
    const toggleMain = document.getElementById('duty-float-toggle-btn');
    const iconMsg = toggleMain?.querySelector('.icon-msg');
    const iconClose = toggleMain?.querySelector('.icon-close');

    if (stack && toggleMain) {
        toggleMain.addEventListener('click', function(e) {
            e.stopPropagation();
            const isOpen = stack.classList.toggle('is-expanded');
            
            if (iconMsg && iconClose) {
                if (isOpen) {
                    iconMsg.style.display = 'none';
                    iconClose.style.display = 'block';
                } else {
                    iconMsg.style.display = 'block';
                    iconClose.style.display = 'none';
                }
            }
        });
        
        // Закрываем меню, если кликнули вне
        document.addEventListener('click', function(e) {
            if (!stack.contains(e.target)) {
                if (stack.classList.contains('is-expanded')) {
                    stack.classList.remove('is-expanded');
                    if (iconMsg && iconClose) {
                        iconMsg.style.display = 'block';
                        iconClose.style.display = 'none';
                    }
                }
            }
        });
    }
})();
</script>
@endif
