<div class="catalog-product">
    @if($product->special > 0)
    <span class="catalog-product__discount">Спец. цена</span>
    @elseif(!empty($product->is_hit))
    <span class="catalog-product__discount catalog-product__discount--hit">🔥 Хит</span>
    @endif
    <a href="{{ $product->url }}" class="catalog-product__image {{ $product->isSold() ? 'catalog-product__image--sold' : '' }}">
        <img src="{{ $product->main_image }}" alt="{{ $product->name }}">
    </a>
    <div class="catalog-product__content">
        <div class="catalog-product__info">
            <span class="catalog-product__code">{{ $product->model ?? 'N/A' }}</span>
            <p class="catalog-product__status {{ $product->isSold() ? 'catalog-product__status--sold' : '' }}">
                @if($product->isSold())
                    Продан
                @elseif($product->availability == 10)
                    <img src="{{ asset('images/icons/clock.svg') }}" alt=""> Скоро в продаже
                @elseif($product->availability == 8)
                    Под заказ
                @elseif($product->availability == 9)
                    Забронировано
                @elseif($product->availability == 11)
                    Под реставрацию
                @else
                    <img src="{{ asset('images/icons/check-icon.svg') }}" alt=""> В наличии
                @endif
            </p>
        </div>
        <div class="catalog-product__price">
            @if($product->isSold())
                <span style="color: #999;">Уточните</span>
            @else
                {{ $product->display_price }}
                @if($product->special > 0)
                <div class="catalog-product__old">
                    <span class="catalog-product__old-price">{{ number_format($product->price, 0, ',', ' ') }} ₽</span>
                </div>
                @endif
            @endif
        </div>
        <h3 class="catalog-product__title">
            {{ $product->name }}
        </h3>
    </div>
</div>
