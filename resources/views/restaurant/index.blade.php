@extends('layouts.base')

@section('title', 'Старинная и антикварная мебель - WoodStream')

@section('content')
<x-breadcrumbs.index :items="[
    ['title' => 'Главная', 'url' => route('home')],
    ['title' => 'Старинная и антикварная мебель', 'url' => null]
]" />

<h1 class="visually-hidden">Мебель для ресторанов и кафе</h1>

<section class="content">
    <div class="container">
        <h2 class="section-title">Старинная и антикварная мебель</h2>
        <p>
            Ателье мебели «Woodstream» предлагает старинную и антикварную мебель для создания уникального интерьера.
        </p>
        <p>
            Наша коллекция включает в себя винтажную мебель и предметы интерьера, которые способны украсить любое пространство и создать атмосферу уюта и изысканности.
        </p>
        
        @foreach($portfolio as $item)
        <h3 class="content-name" id="portfolio-{{ $item->id }}">{{ $item->title }}</h3>
        <div class="content-images">
            @if($item->image_paths && count($item->image_paths) > 0)
                @foreach($item->image_paths as $imagePath)
                <a href="{{ $imagePath }}" data-fancybox="gallery-{{ $item->id }}">
                    <img src="{{ $imagePath }}" alt="{{ $item->title }}" loading="lazy">
                </a>
                @endforeach
            @endif
        </div>
        @endforeach
    </div>
</section>

<x-seo-text>
    Антикварные гостиные, столовые, кабинеты, спальни.
    <br> <br>
    Если вы поклонник винтажного стиля в интерьере, то создать такую изысканную обстановку у себя дома или в заведении не составит труда. Ведь в нашем магазине есть комплекты и предметы мебели, чтобы оборудовать настоящие комнаты и любые пространства. Винтажная мебель придаст эксклюзивности обстановке, подчеркнет вкус владельца и станет его поводом для гордости.
</x-seo-text>

<x-faq />
@endsection
