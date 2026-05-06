@extends('layouts.base')

@section('title', 'О нас - WoodStream')

@section('content')
<x-breadcrumbs.index :items="[
    ['title' => 'О нас']
]" />

<h1 class="visually-hidden">О компании WoodStream</h1>

<section class="content">
    <div class="container">
        <h2 class="section-title">{{ setting('about_title', 'Добро пожаловать в мир старины с ВУДСТРИМ!') }}</h2>
        <p>
            {{ setting('about_text_1', 'Мы специализируемся на винтажной мебели 19-20 века и предметов интерьера. На нашем огромном складе в Москве представлено более 10 000 единиц различной старинной мебели, среди которых вы обязательно найдете то, что подходит именно для вашего интерьера.') }}
        </p>
        <p>
            {{ setting('about_text_2', 'Наши опытные менеджеры всегда готовы помочь с подбором эксклюзивных и редких предметов интерьера, отправить фото и видео по вашему запросу. А на нашем сайте вы найдете огромный каталог, который постоянно обновляется новыми поступлениями старинной мебели в наличии в Москве.') }}
        </p>
        <p>
            {{ setting('about_text_3', 'Погрузитесь в атмосферу прошлого и добавьте неповторимый шарм вашему интерьеру с помощью ВУДСТРИМ!') }}
        </p>
        <h3 class="content-name">
            {{ setting('about_requisites_title', 'Наши реквизиты:') }}
        </h3>
        <p>
            {!! setting('about_requisites_text', 'Название: ОБЩЕСТВО С ОГРАНИЧЕННОЙ ОТВЕТСТВЕННОСТЬЮ "ВУДСТРИМ" <br> ИНН: 6382067679') !!}
        </p>
        <h3 class="content-name">{{ setting('about_payment_title', 'Способы оплаты:') }}</h3>
        <p><em>{{ setting('about_payment_1', 'Безналичный рассчет') }}</em></p>
        <p><em>{{ setting('about_payment_2', 'Карта') }}</em></p>
        <p><em>{{ setting('about_payment_3', 'Наличные') }}</em></p>
        <p>{{ setting('about_payment_note', 'Свяжитесь с менеджерами для уточнения деталей платежа') }}</p>
    </div>
</section>

<x-seo-text />

<x-faq />
@endsection

