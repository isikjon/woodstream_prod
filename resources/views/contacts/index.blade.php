@extends('layouts.base')

@section('title', 'Контакты - WoodStream')

@section('content')
<x-breadcrumbs.index :items="[
    ['title' => 'Главная', 'url' => route('home')],
    ['title' => 'Контакты', 'url' => null]
]" />

<h1 class="visually-hidden">Контакты WoodStream</h1>

<section class="content">
    <div class="container">
        <h2 class="section-title">{{ setting('contacts_title', 'Контакты') }}</h2>

        <h2 class="content-title">{{ setting('contacts_address_title', 'Адрес') }}</h2>
        <p><strong>ЮРИДИЧЕСКИЙ АДРЕС</strong></p>
        <p>
            {{ setting('contacts_address_text', '445143, Россия, Самарская обл., Ставропольский м.р-н, Подстепки с.п., Подстепки с., Лазурный пер., д. 5, кв. 15') }}
        </p>

        <h3 class="content-name">{{ setting('contacts_managers_text', 'Наши менеджеры всегда на связи и ответят на все вопросы') }}</h3>
        <x-contacts-list />
        <h2 class="content-title">{{ setting('contacts_social_title', 'Соцсети:') }}</h2>
        <div class="content-grid content-grid--social">
            <a href="https://t.me/Woodstream_vintage" target="_blank">
                <img src="{{ asset('images/icons/telegram.svg') }}" alt="">
                <span>Telegram</span>
            </a>
            <a href="https://vk.com/club87567029" target="_blank">
                <img src="{{ asset('images/icons/vk.svg') }}" alt="">
                <span>VK</span>
            </a>
        </div>
    </div>
</section>

<x-seo-text />

<x-faq />
@endsection
