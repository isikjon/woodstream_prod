@extends('layouts.base')

@php
    $isSearch = isset($searchQuery) && $searchQuery !== '';
    $pageTitle = $category
        ? $category->name . ' - WoodStream'
        : ($isSearch ? 'Поиск: ' . $searchQuery . ' - WoodStream' : 'Каталог - WoodStream');
    $breadcrumbs = $isSearch
        ? [
            ['title' => 'Каталог', 'url' => route('catalog')],
            ['title' => 'Поиск'],
            ['title' => '«' . $searchQuery . '»'],
        ]
        : [
            ['title' => 'Каталог', 'url' => $category ? route('catalog') : null],
            $category ? ['title' => $category->name] : ['title' => 'Все товары'],
        ];
    $filterCities = isset($cities) ? $cities : collect();
    $filterCategories = isset($categories) ? $categories : collect();
    $filterStyles = isset($styles) ? $styles : collect();
    $filterCountries = isset($countries) ? $countries : collect();
    $filterPriceRanges = isset($priceRanges) ? $priceRanges : collect();
@endphp

@section('title', $pageTitle)

@section('content')
<style>
.catalog-product {
    transition: box-shadow 0.2s ease, border-radius 0.2s ease;
    border-radius: 20px;
    border: 1px solid transparent;
    background-color: var(--color-white);
}

.catalog-product:hover {
    box-shadow: 0px 0px 16px 4px rgba(34, 60, 80, 0.21);
    border-radius: 20px;
    opacity: 1 !important;
}

.woodstream-pagination {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 16px;
    margin-top: 48px;
    padding: 32px 0;
}
.woodstream-pagination__info {
    color: #909CAB;
    font-size: 14px;
    font-weight: 400;
    line-height: 1.4;
}
.woodstream-pagination__nav {
    display: flex;
    align-items: center;
    gap: 24px;
}
.woodstream-pagination__arrow {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 40px;
    height: 40px;
    color: #909CAB;
    text-decoration: none;
    transition: color 0.2s ease;
}
.woodstream-pagination__arrow:hover {
    color: #1D2229;
}
.woodstream-pagination__arrow--disabled {
    opacity: 0.3;
    cursor: default;
    pointer-events: none;
}
.woodstream-pagination__logo {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}
.woodstream-pagination__brand {
    display: flex;
    align-items: baseline;
    font-family: 'Cormorant Garamond', Georgia, serif;
    font-size: 28px;
    font-weight: 600;
    color: #1D2229;
    letter-spacing: -0.5px;
    user-select: none;
}
.woodstream-pagination__w {
    color: #1D2229;
}
.woodstream-pagination__o {
    color: #909CAB;
    transition: color 0.2s ease;
}
.woodstream-pagination__o--active {
    color: #D4A574;
}
.woodstream-pagination__rest {
    color: #1D2229;
}
.woodstream-pagination__pages {
    display: flex;
    align-items: center;
    gap: 4px;
}
.woodstream-pagination__page {
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 32px;
    height: 32px;
    padding: 0 8px;
    color: #909CAB;
    font-size: 14px;
    font-weight: 500;
    text-decoration: none;
    transition: color 0.2s ease;
}
.woodstream-pagination__page:hover {
    color: #1D2229;
}
.woodstream-pagination__page--active {
    color: #D4A574;
    font-weight: 600;
    pointer-events: none;
}
body.dark .woodstream-pagination__brand {
    color: #E2E8EF;
}
body.dark .woodstream-pagination__w,
body.dark .woodstream-pagination__rest {
    color: #E2E8EF;
}
body.dark .woodstream-pagination__o {
    color: #6E7B88;
}
body.dark .woodstream-pagination__o--active {
    color: #D4A574;
}
body.dark .woodstream-pagination__arrow {
    color: #6E7B88;
}
body.dark .woodstream-pagination__arrow:hover {
    color: #E2E8EF;
}
body.dark .woodstream-pagination__info {
    color: #6E7B88;
}
body.dark .woodstream-pagination__page {
    color: #6E7B88;
}
body.dark .woodstream-pagination__page:hover {
    color: #E2E8EF;
}
body.dark .woodstream-pagination__page--active {
    color: #D4A574;
}
@media (max-width: 768px) {
    .woodstream-pagination {
        margin-top: 32px;
        padding: 24px 0;
    }
    .woodstream-pagination__nav {
        gap: 16px;
        width: 100%;
        justify-content: space-between;
    }
    .woodstream-pagination__brand {
        font-size: 20px;
    }
    .woodstream-pagination__page {
        min-width: 28px;
        height: 28px;
        font-size: 13px;
    }
    .woodstream-pagination__arrow {
        width: 32px;
        height: 32px;
    }
}
@media (max-width: 480px) {
    .woodstream-pagination__brand {
        font-size: 16px;
    }
    .woodstream-pagination__page {
        min-width: 24px;
        height: 24px;
        font-size: 12px;
        padding: 0 4px;
    }
    .woodstream-pagination__pages {
        gap: 2px;
    }
}

/* ============================================
   ИСПРАВЛЕНИЕ: Кнопки фильтра ВСЕГДА видимы
   ============================================ */
.catalog-filter__buttons {
    display: flex !important;
    visibility: visible !important;
    opacity: 1 !important;
    flex-direction: column;
    gap: 10px;
    padding: 20px 0;
    margin-top: 20px;
    border-top: 1px solid #E5E5E5;
    position: relative;
    z-index: 10;
}

body.dark .catalog-filter__buttons {
    border-top-color: #4D5965;
}

@media (max-width: 1190px) {
    .catalog-filter__buttons {
        position: sticky;
        bottom: 0;
        background-color: var(--bg-color);
        padding: 20px 16px;
        box-shadow: 0 -4px 12px rgba(0, 0, 0, 0.1);
    }
}

.catalog-filter__buttons .catalog-filter__close {
    position: relative;
    top: 0;
    left: 0;
    right: 0;
    width: 100%;
    height: auto;
    margin: 0;
    border: 1px solid #E1E4E7;
    background-color: transparent;
    color: var(--color-text);
    font-size: 14px;
    font-style: normal;
    font-weight: 500;
    line-height: 140%;
    padding: 13px;
    border-radius: 10px;
    text-align: center;
    display: block;
    cursor: pointer;
    transition: all 0.3s ease;
}

body.dark .catalog-filter__buttons .catalog-filter__close {
    border-color: #4D5965;
    color: var(--color-text);
}

.catalog-filter__buttons .catalog-filter__close:hover {
    background-color: #f5f5f5;
    opacity: 1;
}

body.dark .catalog-filter__buttons .catalog-filter__close:hover {
    background-color: #4D5965;
}

.catalog-filter__apply {
    padding: 13px;
    background-color: #1D2229 !important;
    border-radius: 10px;
    color: #F0F4FF !important;
    font-size: 16px;
    font-style: normal;
    font-weight: 500;
    line-height: 140%;
    transition: all 0.3s ease;
    cursor: pointer;
    border: none !important;
    width: 100%;
    display: block;
    text-align: center;
}

.catalog-filter__apply:hover {
    background-color: #2a3039 !important;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    opacity: 1 !important;
}

.catalog-load-more-wrap {
    margin-top: 32px;
    padding-bottom: 16px;
}
.catalog-product--new {
    opacity: 0;
    transform: translateY(24px);
    animation: catalogProductFadeIn 0.45s ease forwards;
}
@keyframes catalogProductFadeIn {
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
.catalog-load-more.weekly-all--loading {
    pointer-events: none;
    position: relative;
}
.catalog-load-more.weekly-all--loading span {
    opacity: 0.55;
}
.catalog-load-more.weekly-all--loading::after {
    content: '';
    width: 20px;
    height: 20px;
    border: 2px solid #ccc;
    border-top-color: #333;
    border-radius: 50%;
    animation: catalogBtnSpin 0.65s linear infinite;
    position: absolute;
    right: 24px;
}
@keyframes catalogBtnSpin {
    to { transform: rotate(360deg); }
}
body.dark .catalog-load-more.weekly-all--loading::after {
    border-color: #4D5965;
    border-top-color: #E2E8EF;
}
</style>
<x-breadcrumbs.index :items="$breadcrumbs" />

<h1 class="visually-hidden">{{ $category ? $category->name : ($isSearch ? 'Поиск: ' . $searchQuery : 'Каталог винтажной мебели') }}</h1>

<section class="catalog">
    <div class="container">
        <div class="catalog-grid">
            <form class="catalog-filter" method="GET" action="{{ $isSearch ? route('search') : ($category ? route('catalog.category', $category->slug) : route('catalog')) }}">
                @if($isSearch)
                    <input type="hidden" name="q" value="{{ $searchQuery }}">
                @endif
                <div class="catalog-filter__modal">
                    <h3 class="catalog-filter__name">Фильтры</h3>
                    <div class="catalog-filter__close">
                        <img src="{{ asset('images/icons/close.svg') }}" alt="">
                    </div>
                </div>

                <div class="catalog-filter__item catalog-filter__item--active">
                    <div class="catalog-filter__head">
                        <h4 class="catalog-filter__title">Наличие</h4>
                        <span class="catalog-filter__arrow">
                            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                        </span>
                    </div>
                    <div class="catalog-filter__body">
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="new" value="1" {{ request('new') ? 'checked' : '' }}>
                            <span></span>
                            <p>Новинки</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="available" {{ in_array('available', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>В наличии</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="coming_soon" {{ in_array('coming_soon', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>Скоро в продаже</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="custom_order" {{ in_array('custom_order', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>Под заказ</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="reserved" {{ in_array('reserved', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>Забронировано</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="restoration" {{ in_array('restoration', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>Под реставрацию</p>
                        </label>
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="status[]" value="sold" {{ in_array('sold', (array)request('status', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>Продано</p>
                        </label>
                    </div>
                </div>

                @if($filterCities->isNotEmpty())
                <div class="catalog-filter__item catalog-filter__item--active">
                    <div class="catalog-filter__head">
                        <h4 class="catalog-filter__title">Город наличия</h4>
                        <span class="catalog-filter__arrow">
                            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                        </span>
                    </div>
                    <div class="catalog-filter__body">
                        @foreach($filterCities as $city)
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="city[]" value="{{ $city }}" {{ in_array($city, (array)request('city', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>{{ $city }}</p>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                @if(!$category && $filterCategories->isNotEmpty())
                <div class="catalog-filter__item catalog-filter__item--active">
                    <div class="catalog-filter__head">
                        <h4 class="catalog-filter__title">Категории</h4>
                        <span class="catalog-filter__arrow">
                            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                        </span>
                    </div>
                    <div class="catalog-filter__body">
                        @foreach($filterCategories as $cat)
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="categories[]" value="{{ $cat->id }}" {{ in_array($cat->id, (array)request('categories', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>{{ $cat->name }}</p>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                @if($filterStyles->isNotEmpty())
                <div class="catalog-filter__item catalog-filter__item--active">
                    <div class="catalog-filter__head">
                        <h4 class="catalog-filter__title">Стиль</h4>
                        <span class="catalog-filter__arrow">
                            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                        </span>
                    </div>
                    <div class="catalog-filter__body">
                        @foreach($filterStyles as $style)
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="style[]" value="{{ $style }}" {{ in_array($style, (array)request('style', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>{{ $style }}</p>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                @if($filterPriceRanges->isNotEmpty())
                <div class="catalog-filter__item catalog-filter__item--active">
                    <div class="catalog-filter__head">
                        <h4 class="catalog-filter__title">Цена</h4>
                        <span class="catalog-filter__arrow">
                            <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                        </span>
                    </div>
                    <div class="catalog-filter__body">
                        @foreach($filterPriceRanges as $range)
                        <label class="catalog-filter__label">
                            <input type="checkbox" name="price_range[]" value="{{ $range['key'] }}" {{ in_array($range['key'], (array)request('price_range', [])) ? 'checked' : '' }}>
                            <span></span>
                            <p>{{ $range['label'] }} <span style="color: #999;">({{ $range['count'] }})</span></p>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="catalog-filter__buttons">
                    <button type="submit" class="catalog-filter__apply">Применить</button>
                    <a href="{{ $isSearch ? route('search', ['q' => $searchQuery]) : ($category ? route('catalog.category', $category->slug) : route('catalog')) }}" class="catalog-filter__close">Сбросить</a>
                </div>
            </form>

            <div class="catalog-products">
                <div class="section-top">
                    <h2 class="section-title">
                        @if($isSearch)
                            Результаты поиска: <span class="catalog-search-query">«{{ $searchQuery }}»</span>
                        @else
                            {{ $category ? $category->name : 'Все товары' }}
                        @endif
                    </h2>
                    <div class="catalog-count">
                        @if($isSearch)
                            По запросу «{{ $searchQuery }}» найдено
                        @else
                            Найдено:
                        @endif
                        <span>{{ $products->total() }} 
                        @if($products->total() == 1)
                            товар
                        @elseif($products->total() >= 2 && $products->total() <= 4)
                            товара
                        @else
                            товаров
                        @endif
                        </span>
                    </div>
                </div>

                <button class="catalog-filter__opener">
                    Фильтры
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" fill="none">
                        <path d="M15.3333 4.58416H13.5093C13.3665 4.05755 13.0542 3.5926 12.6208 3.26111C12.1874 2.92961 11.657 2.75 11.1113 2.75C10.5657 2.75 10.0352 2.92961 9.60182 3.26111C9.16842 3.5926 8.85619 4.05755 8.71333 4.58416H0.666667C0.489856 4.58416 0.320286 4.65439 0.195262 4.77942C0.0702379 4.90444 0 5.07401 0 5.25082C0 5.42763 0.0702379 5.5972 0.195262 5.72223C0.320286 5.84725 0.489856 5.91749 0.666667 5.91749H8.71333C8.85619 6.4441 9.16842 6.90904 9.60182 7.24054C10.0352 7.57203 10.5657 7.75165 11.1113 7.75165C11.657 7.75165 12.1874 7.57203 12.6208 7.24054C13.0542 6.90904 13.3665 6.4441 13.5093 5.91749H15.3333C15.5101 5.91749 15.6797 5.84725 15.8047 5.72223C15.9298 5.5972 16 5.42763 16 5.25082C16 5.07401 15.9298 4.90444 15.8047 4.77942C15.6797 4.65439 15.5101 4.58416 15.3333 4.58416ZM11.1113 6.41749C10.8806 6.41749 10.655 6.34907 10.4632 6.22087C10.2713 6.09268 10.1218 5.91047 10.0335 5.69729C9.94517 5.48411 9.92207 5.24953 9.96708 5.02322C10.0121 4.79691 10.1232 4.58903 10.2864 4.42586C10.4495 4.2627 10.6574 4.15159 10.8837 4.10657C11.11 4.06156 11.3446 4.08466 11.5578 4.17296C11.771 4.26127 11.9532 4.4108 12.0814 4.60266C12.2096 4.79452 12.278 5.02008 12.278 5.25082C12.278 5.56024 12.1551 5.85699 11.9363 6.07578C11.7175 6.29457 11.4208 6.41749 11.1113 6.41749ZM15.3333 10.0842H7.28733C7.14424 9.55767 6.83188 9.0929 6.39845 8.76154C5.96501 8.43018 5.43459 8.25065 4.889 8.25065C4.34341 8.25065 3.81299 8.43018 3.37955 8.76154C2.94612 9.0929 2.63376 9.55767 2.49067 10.0842H0.666667C0.489856 10.0842 0.320286 10.1544 0.195262 10.2794C0.0702379 10.4044 0 10.574 0 10.7508C0 10.9276 0.0702379 11.0972 0.195262 11.2222C0.320286 11.3473 0.489856 11.4175 0.666667 11.4175H2.49067C2.63376 11.944 2.94612 12.4088 3.37955 12.7401C3.81299 13.0715 4.34341 13.251 4.889 13.251C5.43459 13.251 5.96501 13.0715 6.39845 12.7401C6.83188 12.4088 7.14424 11.944 7.28733 11.4175H15.3333C15.5101 11.4175 15.6797 11.3473 15.8047 11.2222C15.9298 11.0972 16 10.9276 16 10.7508C16 10.574 15.9298 10.4044 15.8047 10.2794C15.6797 10.1544 15.5101 10.0842 15.3333 10.0842ZM4.88867 11.9175C4.65792 11.9175 4.43236 11.8491 4.2405 11.7209C4.04864 11.5927 3.89911 11.4105 3.81081 11.1973C3.72251 10.9841 3.6994 10.7495 3.74442 10.5232C3.78943 10.2969 3.90055 10.089 4.06371 9.92587C4.22687 9.76271 4.43475 9.65159 4.66106 9.60658C4.88737 9.56156 5.12195 9.58466 5.33513 9.67297C5.54831 9.76127 5.73052 9.9108 5.85871 10.1027C5.98691 10.2945 6.05533 10.5201 6.05533 10.7508C6.0548 11.0601 5.93172 11.3565 5.71304 11.5752C5.49436 11.7939 5.19792 11.917 4.88867 11.9175Z" fill="#F0F4FF" />
                    </svg>
                </button>

                <div class="catalog-quick">
                    <h2>Быстрые фильтры:</h2>
                    <div class="catalog-quick__filters">
                        <a href="{{ $category ? route('catalog.category', $category->slug) : route('catalog') }}" 
                           class="catalog-quick__filter {{ !request()->hasAny(['status', 'new', 'city', 'categories', 'style', 'century']) ? 'catalog-quick__filter--active' : '' }}">
                            Все
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['available'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('available', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            В наличии
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['coming_soon'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('coming_soon', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            Скоро в наличии
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['restoration'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('restoration', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            Под реставрацию
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['custom_order'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('custom_order', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            Под заказ
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['reserved'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('reserved', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            Забронировано
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['status' => ['sold'], 'page' => null]) }}" 
                           class="catalog-quick__filter {{ in_array('sold', (array)request('status', [])) ? 'catalog-quick__filter--active' : '' }}">
                            Продано
                        </a>
                    </div>
                </div>

                @php
                    $catalogUseLoadMore = $products->onFirstPage() && $products->total() > $products->count();
                    $catalogBatchSize = (int) config('products.load_more_batch', 9);
                @endphp
                <div
                    class="catalog-products__grid catalog-products__grid--all"
                    id="catalog-products-grid"
                    data-load-more-url="{{ $isSearch ? route('search.load-more') : route('catalog.load-more') }}"
                    data-is-search="{{ $isSearch ? '1' : '0' }}"
                    data-category-slug="{{ $category->slug ?? '' }}"
                    data-batch-size="{{ $catalogBatchSize }}"
                    data-offset="{{ $products->count() }}"
                    data-total="{{ $products->total() }}"
                    data-shown-to="{{ $products->lastItem() ?? 0 }}"
                >
                    @forelse($products as $product)
                        @include('catalog.partials.product-card', ['product' => $product])
                    @empty
                    <div class="catalog-empty" style="grid-column: 1 / -1; text-align: center; padding: 60px 0;">
                        <h3>Товары не найдены</h3>
                        @if($isSearch)
                            <p>По запросу «{{ $searchQuery }}» ничего не найдено. Попробуйте изменить поисковую фразу.</p>
                        @else
                            <p>Попробуйте изменить параметры фильтра</p>
                        @endif
                    </div>
                    @endforelse
                </div>

                @if($catalogUseLoadMore ?? false)
                <div class="catalog-load-more-wrap">
                    <button type="button" class="weekly-all catalog-load-more" id="catalog-load-more-btn">
                        <span>Показать ещё</span>
                        <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
                    </button>
                </div>
                @endif

                @if($products->hasPages())
                    <x-pagination :paginator="$products" />
                @endif
            </div>
        </div>
    </div>
</section>

<x-seo-text>
    Антикварные гостиные, столовые, кабинеты, спальни.
    <br> <br>
    Если вы поклонник винтажного стиля в интерьере, то создать такую изысканную обстановку у себя дома или в заведении не составит труда. Ведь в нашем магазине есть комплекты и предметы мебели, чтобы оборудовать настоящие комнаты и любые пространства. Винтажная мебель придаст эксклюзивности обстановке, подчеркнет вкус владельца и станет его поводом для гордости.
</x-seo-text>

<x-faq />

<style>
.catalog-product__image img {
    object-fit: contain !important;
}
</style>
@if(!empty($catalogUseLoadMore) && $catalogUseLoadMore)
<script>
document.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('catalog-products-grid');
    var btn = document.getElementById('catalog-load-more-btn');
    var infoEl = document.querySelector('.woodstream-pagination__info');
    if (!grid || !btn) return;

    var url = grid.getAttribute('data-load-more-url');
    var isSearch = grid.getAttribute('data-is-search') === '1';
    var categorySlug = grid.getAttribute('data-category-slug') || '';
    var batchSize = parseInt(grid.getAttribute('data-batch-size') || '9', 10);
    var offset = parseInt(grid.getAttribute('data-offset') || '0', 10);
    var total = parseInt(grid.getAttribute('data-total') || '0', 10);
    var loading = false;

    function updateInfo(shownTo) {
        if (!infoEl) return;
        var from = total > 0 ? 1 : 0;
        infoEl.textContent = 'Показано ' + from + ' – ' + shownTo + ' из ' + total + ' результатов';
    }

    btn.addEventListener('click', async function () {
        if (loading || offset >= total) return;
        loading = true;
        btn.classList.add('weekly-all--loading');
        var span = btn.querySelector('span');
        var prevText = span ? span.textContent : '';
        if (span) span.textContent = 'Загрузка...';

        try {
            var params = new URLSearchParams(window.location.search);
            params.delete('page');
            params.set('offset', String(offset));
            params.set('limit', String(batchSize));
            if (!isSearch && categorySlug) {
                params.set('category_slug', categorySlug);
            }
            var fetchUrl = url + (url.indexOf('?') >= 0 ? '&' : '?') + params.toString();

            var response = await fetch(fetchUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } });
            var data = await response.json();

            if (data.success && data.html) {
                var temp = document.createElement('div');
                temp.innerHTML = data.html;
                var newItems = temp.querySelectorAll('.catalog-product');
                newItems.forEach(function (el, i) {
                    el.classList.add('catalog-product--new');
                    el.style.animationDelay = (i * 0.08) + 's';
                    grid.appendChild(el);
                });

                offset = data.loadedTotal != null ? data.loadedTotal : offset + (data.count || 0);
                grid.setAttribute('data-offset', String(offset));
                updateInfo(Math.min(offset, total));

                if (newItems.length) {
                    setTimeout(function () {
                        newItems[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    }, 80);
                }

                if (!data.hasMore || data.count === 0) {
                    btn.style.display = 'none';
                }
            }
        } catch (e) {
            console.error('Catalog load more:', e);
        } finally {
            loading = false;
            btn.classList.remove('weekly-all--loading');
            if (span && btn.style.display !== 'none') span.textContent = prevText || 'Показать ещё';
        }
    });
});
</script>
@endif
@endsection

