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

