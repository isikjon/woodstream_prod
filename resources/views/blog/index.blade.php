@extends('layouts.base')

@section('title', 'Блог - WoodStream')

@section('content')
<div class="breadcrumbs">
    <div class="container">
        <ul class="breadcrumbs-list">
            <li class="breadcrumbs-item">
                <a href="{{ route('home') }}" class="breadcrumbs-link">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16"
                        fill="none">
                        <path
                            d="M11.3333 11.9973V15.9998H14C15.1046 15.9998 16 15.1038 16 13.9986V7.91413C16.0002 7.56757 15.8655 7.23455 15.6247 6.98555L9.95934 0.857045C8.95972 -0.225192 7.27259 -0.29164 6.19103 0.708608C6.13965 0.756113 6.09016 0.805631 6.04269 0.857045L0.387344 6.98355C0.139158 7.23359 -8.9569e-05 7.57172 4.32253e-08 7.92413V13.9986C4.32253e-08 15.1038 0.895437 15.9998 2 15.9998H4.66666V11.9973C4.67912 10.1783 6.14684 8.69289 7.91894 8.65012C9.75031 8.6059 11.3194 10.1166 11.3333 11.9973Z"
                            fill="#1D2229" />
                        <path
                            d="M8 9.99628C6.89544 9.99628 6 10.8923 6 11.9975V16H10V11.9975C10 10.8923 9.10456 9.99628 8 9.99628Z"
                            fill="#1D2229" />
                    </svg>
                    Главная
                </a>
                <span>/</span>
            </li>
            <li class="breadcrumbs-list">
                <span class="breadcrumbs-link breadcrumbs-link--active">Блог</span>
            </li>
        </ul>
    </div>
</div>

<h1 class="visually-hidden">Блог о винтажной мебели</h1>

<section class="blog blog--page">
    <div class="container">
        <h2 class="section-title">Блог</h2>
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
                        @if($blog->created_at)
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

<section class="ceo">
    <div class="container">
        <h2 class="section-title">Антикварная мебель: гостиные, столовые, кабинеты, спальни — в Москве</h2>
        <p class="ceo-text">
            Антикварные гостиные, столовые, кабинеты, спальни.
            <br> <br>
            Если вы поклонник винтажного стиля в интерьере, то создать такую изысканную обстановку у себя дома или в заведении не составит труда. Ведь в нашем магазине есть комплекты и предметы мебели, чтобы оборудовать настоящие комнаты и любые пространства. Винтажная мебель придаст эксклюзивности обстановке, подчеркнет вкус владельца и станет его поводом для гордости.
        </p>
    </div>
</section>

<x-faq />

@endsection
