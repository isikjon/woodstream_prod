<div id="cookie-banner" class="cookie-banner" aria-live="polite" role="region" aria-label="Уведомление о файлах cookie">
    <div class="cookie-banner__inner">
        <p class="cookie-banner__text">
            Сайты woodstream.online и его доменное зеркало вудстрим.рф используют файлы cookie для корректной работы сайта, аналитики и персонализации контента.
            Продолжая использовать сайт, вы соглашаетесь с нашей
            <a href="{{ route('cookie-policy') }}" class="cookie-banner__link">политикой использования cookie</a>.
        </p>
        <div class="cookie-banner__actions">
            <button type="button" class="cookie-banner__btn" id="cookie-accept-btn">Принять</button>
            <a href="{{ route('cookie-policy') }}" class="cookie-banner__more">Подробнее</a>
        </div>
    </div>
</div>

<style>
.cookie-banner {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    z-index: 9999;
    background: var(--color-white);
    border-top: 1px solid var(--color-light-muted);
    box-shadow: 0 -4px 24px rgba(0,0,0,0.08);
    transform: translateY(100%);
    transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
}

.cookie-banner.is-visible {
    transform: translateY(0);
}

.cookie-banner__inner {
    max-width: 1160px;
    margin: 0 auto;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 24px;
}

.cookie-banner__text {
    flex: 1;
    margin: 0;
    font-family: "Manrope", sans-serif;
    font-size: 14px;
    line-height: 1.6;
    color: var(--color-muted);
}

.cookie-banner__link {
    color: var(--color-text);
    text-decoration: underline;
    transition: opacity 0.2s;
}

.cookie-banner__link:hover {
    opacity: 0.7;
}

.cookie-banner__actions {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-shrink: 0;
}

.cookie-banner__btn {
    font-family: "Manrope", sans-serif;
    font-size: 14px;
    font-weight: 600;
    padding: 10px 28px;
    background: var(--color-dark);
    color: #F0F4FF;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    transition: opacity 0.2s;
    white-space: nowrap;
}

.cookie-banner__btn:hover {
    opacity: 0.85;
}

.cookie-banner__more {
    font-family: "Manrope", sans-serif;
    font-size: 13px;
    color: var(--color-grey);
    text-decoration: underline;
    white-space: nowrap;
    transition: color 0.2s;
}

.cookie-banner__more:hover {
    color: var(--color-text);
}

body.dark .cookie-banner {
    border-top-color: rgba(255,255,255,0.08);
    box-shadow: 0 -4px 24px rgba(0,0,0,0.3);
}

@media (max-width: 768px) {
    .cookie-banner__inner {
        flex-direction: column;
        align-items: flex-start;
        gap: 14px;
        padding: 16px;
    }

    .cookie-banner__actions {
        width: 100%;
    }

    .cookie-banner__btn {
        flex: 1;
        text-align: center;
        padding: 11px 20px;
    }
}
</style>

<script>
(function () {
    var banner = document.getElementById('cookie-banner');
    var acceptBtn = document.getElementById('cookie-accept-btn');

    if (!banner) return;

    if (!localStorage.getItem('cookie_consent')) {
        setTimeout(function () {
            banner.classList.add('is-visible');
        }, 600);
    }

    acceptBtn.addEventListener('click', function () {
        localStorage.setItem('cookie_consent', '1');
        banner.classList.remove('is-visible');
        setTimeout(function () {
            banner.style.display = 'none';
        }, 400);
    });
})();
</script>
