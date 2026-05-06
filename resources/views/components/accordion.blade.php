@props(['items' => []])

<div class="accordion">
    @foreach($items as $item)
    <div class="accordion__item">
        <div class="accordion__header">
            <h3 class="accordion__title">{{ $item['question'] ?? '' }}</h3>
            <span class="accordion__arrow">
                <img src="{{ asset('images/icons/arrow_down.svg') }}" alt="">
            </span>
        </div>
        <div class="accordion__body">
            <div class="accordion__content">
                {{ $item['answer'] ?? '' }}
            </div>
        </div>
    </div>
    @endforeach
</div>

