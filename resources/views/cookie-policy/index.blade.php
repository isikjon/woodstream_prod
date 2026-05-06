@extends('layouts.base')

@section('title', 'Политика использования Cookie - WoodStream')
@section('robots', 'noindex, nofollow')
@section('description', 'Узнайте, как WoodStream использует файлы cookie для обеспечения работы сайта, аналитики и персонализации.')

@section('content')
<x-breadcrumbs.index :items="[
    ['title' => 'Главная', 'url' => route('home')],
    ['title' => 'Политика Cookie', 'url' => null]
]" />

<h1 class="visually-hidden">Политика использования Cookie</h1>

<section class="content">
    <div class="container">
        <h2 class="section-title">Политика использования файлов Cookie</h2>

        <div class="politics-info">
            <p><strong>Домен:</strong> woodstream.online</p>
            <p><strong>Оператор:</strong> "Вудстрим"</p>
            <p><strong>Дата вступления в силу:</strong> 1 марта 2026 года</p>
        </div>

        <div class="politics-content">
            <h3 class="content-name">1. Что такое файлы Cookie</h3>
            <p>Cookie — это небольшие текстовые файлы, которые сохраняются на вашем устройстве (компьютере, телефоне, планшете) при посещении сайта. Они помогают сайту "запоминать" ваши действия и предпочтения на определённый период времени, чтобы вам не приходилось вводить их заново при повторных визитах.</p>

            <h3 class="content-name">2. Какие файлы Cookie мы используем</h3>
            <p>На сайтах woodstream.online и его доменном зеркале вудстрим.рф применяются следующие категории файлов Cookie:</p>
            <ul class="politics-list">
                <li><strong>Необходимые Cookie</strong> — обеспечивают базовую работу сайта: авторизацию, навигацию, защиту от подделки запросов (CSRF). Без них сайт не может нормально функционировать.</li>
                <li><strong>Аналитические Cookie</strong> — позволяют нам понимать, как посетители используют сайт: какие страницы посещают, откуда приходят, как долго остаются. Мы используем Яндекс.Метрику для сбора этих данных.</li>
                <li><strong>Функциональные Cookie</strong> — запоминают ваши настройки и предпочтения (например, тему оформления) для улучшения пользовательского опыта.</li>
                <li><strong>Маркетинговые Cookie</strong> — используются для показа релевантной рекламы и отслеживания эффективности рекламных кампаний.</li>
            </ul>

            <h3 class="content-name">3. Конкретные файлы Cookie, которые мы устанавливаем</h3>
            <div class="cookie-table-wrap">
                <table class="cookie-table">
                    <thead>
                        <tr>
                            <th>Название</th>
                            <th>Тип</th>
                            <th>Срок хранения</th>
                            <th>Назначение</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>XSRF-TOKEN</code></td>
                            <td>Необходимый</td>
                            <td>Сессия</td>
                            <td>Защита от межсайтовой подделки запросов</td>
                        </tr>
                        <tr>
                            <td><code>woodstream_session</code></td>
                            <td>Необходимый</td>
                            <td>2 часа</td>
                            <td>Хранение данных текущей сессии</td>
                        </tr>
                        <tr>
                            <td><code>cookie_consent</code></td>
                            <td>Функциональный</td>
                            <td>1 год</td>
                            <td>Фиксация вашего согласия с политикой Cookie</td>
                        </tr>
                        <tr>
                            <td><code>_ym_*</code></td>
                            <td>Аналитический</td>
                            <td>До 1 года</td>
                            <td>Яндекс.Метрика — анализ посещаемости сайта</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <h3 class="content-name">4. Сторонние Cookie</h3>
            <p>Помимо наших собственных Cookie, на сайте могут быть установлены файлы Cookie от сторонних сервисов:</p>
            <ul class="politics-list">
                <li><strong>Яндекс.Метрика</strong> — веб-аналитика. <a href="https://yandex.ru/legal/confidential/" target="_blank" rel="noopener">Политика конфиденциальности Яндекс</a>.</li>
                <li><strong>Платёжные провайдеры</strong> — при оформлении заказа могут устанавливать технические Cookie для обработки платежей.</li>
            </ul>
            <p>Мы не контролируем Cookie, устанавливаемые третьими сторонами, и рекомендуем ознакомиться с их политиками конфиденциальности.</p>

            <h3 class="content-name">5. Как управлять файлами Cookie</h3>
            <p>Вы можете принять или ограничить использование Cookie несколькими способами:</p>
            <ul class="politics-list">
                <li><strong>Через настройки браузера</strong> — большинство браузеров позволяют просматривать, блокировать и удалять файлы Cookie. Найдите раздел "Конфиденциальность" или "Файлы Cookie" в настройках вашего браузера.</li>
                <li><strong>Режим инкогнито</strong> — в этом режиме Cookie не сохраняются между сессиями.</li>
            </ul>
            <p>Обратите внимание: отключение необходимых Cookie может нарушить работу отдельных функций сайта, в том числе авторизацию и оформление заказов.</p>

            <h3 class="content-name">6. Ваше согласие</h3>
            <p>При первом посещении сайта вам показывается баннер с запросом на использование Cookie. Нажимая "Принять", вы даёте согласие на установку всех типов Cookie, описанных в этой политике. Согласие фиксируется в вашем браузере и действительно в течение 1 года.</p>
            <p>Вы можете отозвать согласие в любое время, очистив Cookie в настройках браузера.</p>

            <h3 class="content-name">7. Изменения в политике</h3>
            <p>Мы можем обновлять настоящую Политику. Актуальная версия всегда доступна на этой странице. При существенных изменениях мы уведомим вас через баннер на сайте.</p>

            <h3 class="content-name">8. Контакты</h3>
            <p>Если у вас есть вопросы по использованию Cookie, напишите нам на <a href="mailto:info@woodstream.online">info@woodstream.online</a>.</p>
            <p>Подробнее об обработке персональных данных — в нашей <a href="{{ route('politics') }}">Политике конфиденциальности</a>.</p>
        </div>
    </div>
</section>

<x-seo-text>
    Антикварные гостиные, столовые, кабинеты, спальни.
    <br> <br>
    Если вы поклонник винтажного стиля в интерьере, то создать такую изысканную обстановку у себя дома или в заведении не составит труда. Ведь в нашем магазине есть комплекты и предметы мебели, чтобы оборудовать настоящие комнаты и любые пространства. Винтажная мебель придаст эксклюзивности обстановке, подчеркнет вкус владельца и станет его поводом для гордости.
</x-seo-text>

<x-faq />
@endsection

@push('styles')
<style>
.politics-info {
    margin: 30px 0;
    padding: 20px;
    background: var(--color-white);
    border-radius: 8px;
    border-left: 4px solid var(--color-text);
}

.politics-info p {
    margin: 10px 0;
    line-height: 1.6;
    color: var(--color-text);
}

.politics-info strong {
    color: var(--color-text);
    font-weight: 600;
}

.politics-content {
    margin-top: 30px;
}

.politics-content h3.content-name {
    font-size: 20px;
    font-weight: 600;
    color: var(--color-text);
    margin: 30px 0 15px 0;
    line-height: 1.4;
}

.politics-content p {
    margin: 15px 0;
    line-height: 1.8;
    color: var(--color-muted);
}

.politics-content a {
    color: var(--color-text);
    text-decoration: underline;
    transition: opacity 0.2s;
}

.politics-content a:hover {
    opacity: 0.8;
}

.politics-list {
    margin: 15px 0;
    padding-left: 25px;
    list-style-type: disc;
    line-height: 1.8;
    color: var(--color-muted);
}

.politics-list li {
    margin: 10px 0;
}

.politics-list strong {
    color: var(--color-text);
}

.cookie-table-wrap {
    overflow-x: auto;
    margin: 20px 0;
    border-radius: 8px;
    border: 1px solid var(--color-light-muted);
}

.cookie-table {
    width: 100%;
    border-collapse: collapse;
    font-family: "Manrope", sans-serif;
    font-size: 14px;
}

.cookie-table thead th {
    background: var(--color-yellow);
    color: var(--color-text);
    font-weight: 600;
    padding: 12px 16px;
    text-align: left;
    white-space: nowrap;
    border-bottom: 1px solid var(--color-light-muted);
}

.cookie-table tbody td {
    padding: 11px 16px;
    color: var(--color-muted);
    border-bottom: 1px solid var(--color-light-muted);
    vertical-align: top;
}

.cookie-table tbody tr:last-child td {
    border-bottom: none;
}

.cookie-table tbody tr:hover td {
    background: var(--bg-color);
}

.cookie-table code {
    font-family: monospace;
    font-size: 13px;
    background: var(--bg-color);
    padding: 2px 6px;
    border-radius: 4px;
    color: var(--color-text);
}

body.dark .cookie-table thead th {
    background: var(--color-dark);
}

body.dark .cookie-table code {
    background: rgba(255,255,255,0.06);
}

@media (max-width: 768px) {
    .politics-info {
        padding: 15px;
    }

    .politics-content h3.content-name {
        font-size: 18px;
        margin: 25px 0 12px 0;
    }

    .politics-content p {
        margin: 12px 0;
        line-height: 1.7;
    }

    .politics-list {
        padding-left: 20px;
    }

    .politics-list li {
        margin: 8px 0;
    }

    .cookie-table thead th,
    .cookie-table tbody td {
        padding: 10px 12px;
    }
}
</style>
@endpush
