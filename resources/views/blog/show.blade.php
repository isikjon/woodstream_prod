@extends('layouts.base')

@section('title', $blog->title . ' - WoodStream')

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
                <a href="{{ route('blog') }}" class="breadcrumbs-link">Блог</a>
                <span>/</span>
            </li>
            <li class="breadcrumbs-list">
                <span class="breadcrumbs-link breadcrumbs-link--active">{{ $blog->title }}</span>
            </li>
        </ul>
    </div>
</div>

<section class="blog blog--page">
    <div class="container">
        <article class="blog-article">
            <header class="blog-article__header">
                <h1 class="section-title">{{ $blog->title }}</h1>
                <div class="blog-article__meta">
                    <span class="blog-article__date">
                        @if($blog->created_at)
                            {{ $blog->created_at->format('d.m.Y') }}
                        @else
                            {{ now()->format('d.m.Y') }}
                        @endif
                    </span>
                    @if($blog->tags)
                        <span class="blog-article__tags">{{ $blog->tags }}</span>
                    @endif
                </div>
            </header>

            @if($blog->hasFeaturedImage())
                <div class="blog-article__image">
                    <img src="{{ $blog->image_url }}" alt="{{ $blog->title }}" loading="lazy">
                </div>
            @endif

            <div class="blog-article__content">
                {!! $blog->text !!}
            </div>
        </article>

        @if($relatedBlogs->count() > 0)
            <section class="related-blog">
                <h2 class="section-title">Похожие статьи</h2>
                <div class="blog-grid">
                    @foreach($relatedBlogs as $relatedBlog)
                        <div class="blog-item">
                            <a href="{{ route('blog.show', $relatedBlog->slug) }}" class="blog-item__image">
                                <img src="{{ $relatedBlog->image_url }}" alt="{{ $relatedBlog->title }}">
                            </a>
                            <div class="blog-item__content">
                                <span class="blog-item__tags">
                                    {{ $relatedBlog->tags }}
                                </span>
                                <a href="{{ route('blog.show', $relatedBlog->slug) }}">
                                    <h3 class="blog-item__name">{{ $relatedBlog->title }}</h3>
                                </a>
                                <p class="blog-item__text">
                                    {{ $relatedBlog->excerpt }}
                                </p>
                                <div class="blog-item__date">
                                    @if($relatedBlog->created_at)
                                        {{ $relatedBlog->created_at->format('d.m.Y') }}
                                    @else
                                        {{ now()->format('d.m.Y') }}
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif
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

@push('styles')
<style>
.blog-article__header {
    margin-bottom: 30px;
}

.blog-article__meta {
    display: flex;
    flex-wrap: wrap;
    gap: 16px;
    align-items: center;
    margin-top: 15px;
    color: var(--color-grey);
    font-size: 14px;
}
.blog-article__tg-source {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #2AABEE;
    text-decoration: none;
    font-size: 13px;
    font-weight: 500;
    padding: 4px 12px;
    background: rgba(42, 171, 238, 0.1);
    border-radius: 20px;
    transition: background 0.2s ease, color 0.2s ease;
}
.blog-article__tg-source:hover {
    background: rgba(42, 171, 238, 0.2);
    color: #1a8fd1;
}
.blog-article__tg-source svg {
    flex-shrink: 0;
}
.blog-article__updated {
    font-size: 13px;
    color: var(--color-grey);
    font-style: italic;
}

.blog-article__image {
    margin-bottom: 30px;
}

.blog-article__image img {
    width: 100%;
    height: auto;
    border-radius: 8px;
}

.blog-article__content {
    line-height: 1.8;
    color: var(--color-text);
    margin-bottom: 50px;
}

.blog-article__content p {
    color: var(--color-muted);
}

.blog-article__content h1,
.blog-article__content h2,
.blog-article__content h3,
.blog-article__content h4,
.blog-article__content h5,
.blog-article__content h6 {
    color: var(--color-text);
}

.blog-article__content a {
    color: var(--color-text);
}

.blog-article__content ul,
.blog-article__content ol {
    color: var(--color-muted);
}

.related-blog {
    margin-top: 50px;
    padding-top: 30px;
    border-top: 1px solid var(--color-light-muted);
}

body.dark .related-blog {
    border-top-color: #475769;
}
</style>
@endpush
