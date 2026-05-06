@extends('layouts.base')

@section('title', 'WoodStream')

@section('content')
<section class="hero">
    <div class="container">
        <div class="hero__block">
            <a href="{{ url('/') }}" class="hero__logo">
                <img src="{{ asset('images/icons/hero_logo.svg') }}" alt="">
            </a>
            <h1 class="hero__title">{{ setting('hero_title', 'Антикварная мебель в Москве') }}</h1>
        </div>
        <div class="hero__texts">
            <p class=" hero__text hero__text--left">
                {{ setting('hero_text_left', 'Ателье мебели "Woodstream" начало свою деятельность в 2004 году с производства эксклюзивной, качественной мебели ручной работы из натуральной древесины для частных клиентов.') }}
            </p>
            <p class="hero__text hero__text--right">
                {{ setting('hero_text_right', 'Наша студия мебели - это продажа винтажной и антикварной мебели и предметов интерьера (часов, картин, изделий из бронзы и фарфора, люстр) из Европы (Бельгия, Голландия, Франция, Англия, Португалия, Италия).') }}
            </p>
        </div>
    </div>
</section>

<section class="category">
    <div class="container">
        <div class="section-top">
            <h2 class="section-title">Категории</h2>
            <a href="{{ route('catalog') }}" class="go-page">
                Перейти в каталог
                <img src="{{ asset('images/icons/arrow_right.svg') }}" alt="">
            </a>
        </div>
        <div class="category-block">
            <a href="{{ route('catalog.category', 'vintazhnye-shkafy-bufety-vitriny') }}" class="category-item category-item--half category-item--cabinets">
                <span class="category-item__title">Шкафы</span>
                <img src="{{ asset('images/content/category_1.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'myagkaya-mebel-i-stulya') }}"
                class="category-item category-item--small category-item--two--fifths category-item--furniture">
                <span class="category-item__title">Мягкая <br> мебель</span>
                <img src="{{ asset('images/content/category_2.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'stoly-konsoli') }}" class="category-item category-item--three--fifths category-item--tables">
                <span class="category-item__title">Столы,<br> консоли</span>
                <img src="{{ asset('images/content/category_3.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'bufeti') }}" class="category-item category-item--half category-item--buffets">
                <span class="category-item__title">Буфеты</span>
                <img src="{{ asset('images/content/category_4.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'vitrini') }}" class="category-item category-item--three--fifths category-item--vitrines">
                <span class="category-item__title">Витрины</span>
                <img src="{{ asset('images/content/category_5.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'kabinet') }}"
                class="category-item category-item--small category-item--two--fifths category-item--offices">
                <span class="category-item__title">Кабинеты</span>
                <img src="{{ asset('images/content/category_6.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'skidki') }}" class="category-item category-item--half category-item--discount">
                <span class="category-item__title">Скидки</span>
                <img src="{{ asset('images/content/category_7.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'novaya-mebel') }}"
                class="category-item category-item--small category-item--third category-item--new-furniture">
                <span class="category-item__title">Новая <br> мебель</span>
                <img src="{{ asset('images/content/category_new-furniture.png') }}" alt="Новая мебель">
            </a>
            <a href="{{ route('catalog.category', 'spalni') }}"
                class="category-item category-item--small category-item--third category-item--bedrooms">
                <span class="category-item__title">Спальни</span>
                <img src="{{ asset('images/content/category_8.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'osveshenie') }}" class="category-item category-item--two--fifths category-item--lights">
                <span class="category-item__title">Освещение</span>
                <img src="{{ asset('images/content/category_9.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'stolovye') }}" class="category-item category-item--three--fifths category-item--dinning">
                <span class="category-item__title">Столовые</span>
                <img src="{{ asset('images/content/category_10.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'zerkala-konsoli') }}" class="category-item category-item--third category-item--mirrors">
                <span class="category-item__title">Зеркала, <br> консоли</span>
                <img src="{{ asset('images/content/category_11.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'chasy') }}" class="category-item category-item--third category-item--watches">
                <span class="category-item__title">Часы</span>
                <img src="{{ asset('images/content/category_12.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'kamin-kupit') }}" class="category-item category-item--third category-item--stoves">
                <span class="category-item__title">Камины, <br> печи</span>
                <img src="{{ asset('images/content/category_13.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'Skulptury') }}"
                class="category-item category-item--small category-item--third category-item--sculptures">
                <span class="category-item__title">Скульп- <br>туры</span>
                <img src="{{ asset('images/content/category_14.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'komplekty-komnaty') }}" class="category-item category-item--third category-item--rooms">
                <span class="category-item__title">Комплекты, <br> комнаты</span>
                <img src="{{ asset('images/content/category_15.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'podarki') }}"
                class="category-item category-item--small category-item--two--fifths category-item--gifts">
                <span class="category-item__title">Подарки</span>
                <img src="{{ asset('images/content/category_16.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'Textil') }}" class="category-item category-item--third category-item--clothes">
                <span class="category-item__title">Текстиль, <br>одежда</span>
                <img src="{{ asset('images/content/category_17.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'kartiny-gobeleny') }}" class="category-item category-item--two--fifths category-item--paintings">
                <span class="category-item__title">Картины/ <br> Гобелены</span>
                <img src="{{ asset('images/content/category_18.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'mebel-shinuazri') }}" class="category-item category-item--two--fifths category-item--chinoise">
                <span class="category-item__title">Мебель <br> шинуазри</span>
                <img src="{{ asset('images/content/category_19.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'Prihozhie') }}"
                class="category-item category-item--small category-item--third category-item--hallway">
                <span class="category-item__title">Прихожие</span>
                <img src="{{ asset('images/content/category_20.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'malenkaya-mebel-raznoe') }}" class="category-item category-item--half category-item--small-mabel">
                <span class="category-item__title">Маленькая <br> мебель/ <br>разное</span>
                <img src="{{ asset('images/content/category_21.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'raznoe') }}"
                class="category-item category-item--small category-item--third category-item--other">
                <span class="category-item__title">Разное</span>
                <img src="{{ asset('images/content/category_22.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'dressuary-sekretery') }}"
                class="category-item category-item--big category-item--three--fifths category-item--chests">
                <span class="category-item__title">Комоды, <br> дрессуары, <br> секретеры</span>
                <img src="{{ asset('images/content/category_23.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'vintag-doll') }}"
                class="category-item category-item--bigger category-item--three--fifths category-item--toys">
                <span class="category-item__title">Куклы <br> винтажные</span>
                <img src="{{ asset('images/content/category_24.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'starinnaya-mebel-v-nalichii-v-rossii') }}"
                class="category-item category-item--bigger category-item--three--fifths category-item--antiques">
                <span class="category-item__title">Старинная <br> мебель в наличии <br> в России</span>
                <img src="{{ asset('images/content/category_25.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'farforovaya-posuda-statuetki-vazy') }}"
                class="category-item category-item--big category-item--three--fifths category-item--vases">
                <span class="category-item__title">Фарфоровая <br> посуда, <br> статуэтки, вазы</span>
                <img src="{{ asset('images/content/category_26.png') }}" alt="">
            </a>
            <a href="{{ route('catalog.category', 'prodano-arhiv') }}"
                class="category-item category-item--small category-item--two--fifths category-item--archive">
                <span class="category-item__title">Продано, <br> архив</span>
                <img src="{{ asset('images/content/category_27.png') }}" alt="">
            </a>
        </div>
    </div>
</section>

<section class="antique">
    <div class="container">
        <div class="antique-grid">
            <div class="antique-infos">
                <h2 class="section-title">{{ setting('antique_title', 'Магазин антикварной старинной мебели - Вудстрим') }}</h2>
                <p class="antique-text">
                    {!! setting('antique_text', 'ВУДСТРИМ — это большой склад старинной мебели в Москве. <br> <br> Каждую неделю мы привозим из Европы 100+ единиц мебели. Публикуем на нашем сайте, в телеграм канале и инстаграм. <br> <br> Регистрируйтесь на нашем сайте. <br> <br> Пишите нашим менеджерам в Whatsapp и Директ, и узнавайте о новинках первыми.') !!}
                </p>
            </div>
            <div class="antique-swiper ">
                <div class="swiper">
                    <div class="swiper-wrapper">
                        @foreach($antiqueProducts as $product)
                        <div class="swiper-slide">
                            <a href="{{ $product->url }}" class="antique-item">
                                <div class="antique-item__image">
                                    <img src="{{ $product->main_image }}" alt="{{ $product->name }}">
                                </div>
                                <div class="antique-item__content" style="color: #111827;">
                                    <div class="antique-item__info">
                                        <span class="antique-item__code" style="color: #000;">{{ $product->model ?? 'N/A' }}</span>
                                        <p class="antique-item__status" style="color: #000;">
                                            <img src="{{ asset('images/icons/check-icon.svg') }}" alt="">
                                            @if($product->availability == 5)
                                                Продан
                                            @elseif($product->availability == 10)
                                                Скоро в продаже
                                            @elseif($product->availability == 8)
                                                Под заказ
                                            @elseif($product->availability == 9)
                                                Забронировано
                                            @elseif($product->availability == 11)
                                                Под реставрацию
                                            @else
                                                В наличии
                                            @endif
                                        </p>
                                    </div>
                                    <div class="antique-item__price" style="color: #000;">
                                        {{ number_format($product->price, 0, ',', ' ') }} ₽
                                    </div>
                                    <h3 class="antique-item__title" style="color: #000;">{{ $product->name }}</h3>
                                </div>
                            </a>
                        </div>
                        @endforeach
                    </div>
                </div>
                <div class="swiper-button-next antique-button__next">
                    <img src="{{ asset('images/icons/slider-right.svg') }}" alt="">
                </div>
            </div>
        </div>
    </div>
</section>

@if(!empty($hitProducts) && $hitProducts->isNotEmpty())
<section class="weekly weekly--hits">
    <div class="container">
        <div class="section-top">
            <h2 class="section-title">Хиты</h2>
            <a href="{{ route('catalog') }}" class="go-page">
                Смотреть все
                <img src="{{ asset('images/icons/arrow_right.svg') }}" alt="">
            </a>
        </div>
        <div class="weekly-grid">
            @foreach($hitProducts as $product)
                @include('home.partials.hit-product', ['product' => $product])
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="weekly">
    <div class="container">
        <h2 class="section-title">Новинки недели</h2>
        <div class="weekly-grid">
            @foreach($weeklyProducts as $product)
            <a href="{{ $product->url }}" class="weekly-product">
                <div class="weekly-product__image">
                    <img src="{{ $product->main_image }}" alt="{{ $product->name }}">
                </div>
                @if($product->special > 0)
                    <span class="weekly-product__type">Спец. цена</span>
                @elseif($product->priority > 0)
                <span class="weekly-product__type">Новинка</span>
                @endif
                <div class="weekly-product__content">
                    <div class="weekly-product__info">
                        <span class="weekly-product__code">{{ $product->model ?? 'N/A' }}</span>
                        <p class="weekly-product__status">
                            <img src="{{ asset('images/icons/check-icon.svg') }}" alt=""> 
                            @if($product->isSold())
                                Продан
                            @elseif($product->availability == 10)
                                Скоро в продаже
                            @elseif($product->availability == 8)
                                Под заказ
                            @else
                                В наличии
                            @endif
                        </p>
                    </div>
                    <div class="weekly-product__price">
                        @if($product->isSold())
                            <span style="color: #fff !important;">Уточните</span>
                        @elseif($product->special > 0)
                            {{ number_format($product->special, 0, ',', ' ') }} ₽
                        @else
                        {{ number_format($product->price, 0, ',', ' ') }} ₽
                        @endif
                    </div>
                    <h3 class="weekly-product__title">{{ $product->name }}</h3>
                </div>
            </a>
            @endforeach
        </div>
        <button class="weekly-all">
            <span>Показать ещё</span>
            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
        </button>
    </div>
</section>

<section class="blog">
    <div class="container">
        <div class="section-top">
            <h2 class="section-title">Блог</h2>
            <a href="{{ route('blog') }}" class="go-page">
                Перейти в блог
                <img src="{{ asset('images/icons/arrow_right.svg') }}" alt="">
            </a>
        </div>
        <div class="blog-grid">
            @foreach($blogs as $blog)
            <div class="blog-item">
                <a href="{{ route('blog.show', $blog->slug) }}" class="blog-item__image">
                    <img src="{{ $blog->image_url }}" alt="{{ $blog->title }}">
                </a>
                <div class="blog-item__content">
                    <span class="blog-item__tags">
                        {{ $blog->tags }}
                    </span>
                    <a href="{{ route('blog.show', $blog->slug) }}">
                        <h3 class="blog-item__name">{{ $blog->title }}</h3>
                    </a>
                    <p class="blog-item__text">
                        {{ $blog->excerpt }}
                    </p>
                    <div class="blog-item__date">
                        @if($blog->published_at)
                            {{ $blog->published_at->format('d.m.Y') }}
                        @elseif($blog->created_at)
                            {{ $blog->created_at->format('d.m.Y') }}
                        @else
                            {{ now()->format('d.m.Y') }}
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="interior">
    <div class="container">
        <h2 class="section-title">Антикварная мебель фото - в интерьере</h2>
        <div class="interior-swiper">
            <div class="swiper">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-29" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-7.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Подсвечник</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-244" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-2.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Витрина и часы</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-242" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-3.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Кресло</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-238" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-4.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Секретер</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-250" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-5.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Комод Бомбе</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-256" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-6.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Наполный светильник</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-245" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-1.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Стол Silik</span>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="interior-item">
                            <a href="{{ route('reviews') }}#reviews-gallery-64" class="interior-item__image">
                                <img src="{{ asset('images/content/interior-8.png') }}" alt="">
                            </a>
                            <span class="interior-item__name">Бра</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="swiper-button-next interior-button__next">
                <img src="{{ asset('images/icons/slider-right.svg') }}" alt="">
            </div>
        </div>
    </div>
</section>

<x-seo-text />

<x-faq />

<style>
/* Хиты */
.weekly-product--hit .weekly-product__type--hit {
    background: linear-gradient(135deg, #e65c00, #f9d423);
    color: #fff;
    font-weight: 700;
}

.catalog-product__discount--hit {
    background: linear-gradient(135deg, #e65c00, #f9d423) !important;
    color: #fff !important;
}

.weekly-product__image img {
    object-fit: cover !important;
}

.weekly-grid.weekly-grid--loaded .weekly-product:nth-child(n + 17) {
    display: flex !important;
}

.weekly-product--new {
    opacity: 0;
    transform: translateY(30px);
    animation: productFadeIn 0.5s ease forwards;
}

@keyframes productFadeIn {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.weekly-all--loading {
    pointer-events: none;
    position: relative;
}

.weekly-all--loading span {
    opacity: 0.5;
}

.weekly-all--loading::after {
    content: '';
    width: 20px;
    height: 20px;
    border: 2px solid #ccc;
    border-top-color: #333;
    border-radius: 50%;
    animation: btnSpin 0.6s linear infinite;
    position: absolute;
    right: 20px;
}

@keyframes btnSpin {
    to { transform: rotate(360deg); }
}

@media (max-width: 1190px) {
    .antique {
        display: none !important;
    }

    .weekly .section-title {
        font-size: 50px !important;
        font-weight: 700 !important;
        line-height: 110% !important;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loadMoreButton = document.querySelector('.weekly-all');
    if (!loadMoreButton) return;

    let offset = 8;
    const batchSize = {{ (int) config('products.load_more_batch', 9) }};
    let isLoading = false;

    loadMoreButton.addEventListener('click', async function() {
        if (isLoading) return;
        
        isLoading = true;
        loadMoreButton.classList.add('weekly-all--loading');
        const buttonText = loadMoreButton.querySelector('span');
        buttonText.textContent = 'Загрузка...';

        try {
            const response = await fetch(`/api/weekly-products/load-more?offset=${offset}&limit=${batchSize}`);
            const data = await response.json();

            if (data.success && data.html) {
                const weeklyGrid = loadMoreButton.closest('.container')?.querySelector('.weekly-grid');
                if (weeklyGrid) {
                    weeklyGrid.classList.add('weekly-grid--loaded');

                    const temp = document.createElement('div');
                    temp.innerHTML = data.html;
                    const newItems = temp.querySelectorAll('.weekly-product');

                    newItems.forEach(function(item, i) {
                        item.classList.add('weekly-product--new');
                        item.style.animationDelay = (i * 0.1) + 's';
                        weeklyGrid.appendChild(item);
                    });

                    offset += data.count;

                    if (newItems.length > 0) {
                        setTimeout(function() {
                            newItems[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }, 100);
                    }

                    if (!data.hasMore || data.count === 0) {
                        loadMoreButton.style.display = 'none';
                    } else {
                        buttonText.textContent = 'Показать ещё';
                        loadMoreButton.classList.remove('weekly-all--loading');
                    }
                }
            } else {
                buttonText.textContent = 'Показать ещё';
                loadMoreButton.classList.remove('weekly-all--loading');
            }
        } catch (error) {
            console.error('Load more error:', error);
            buttonText.textContent = 'Показать ещё';
            loadMoreButton.classList.remove('weekly-all--loading');
        } finally {
            isLoading = false;
        }
    });
});
</script>
@push('styles')
<style>
.blog-item__image { position: relative; display: block; overflow: hidden; }
.blog-item__tg-badge { position: absolute; top: 12px; right: 12px; width: 32px; height: 32px; background: #2AABEE; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #fff; box-shadow: 0 2px 8px rgba(42,171,238,0.4); z-index: 2; }
.blog-item__tg-badge svg { width: 18px; height: 18px; }
</style>
@endpush
@endsection
