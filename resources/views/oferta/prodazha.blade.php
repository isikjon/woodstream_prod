@extends('layouts.base')

@section('title', 'Оферта продажа - WoodStream')
@section('robots', 'noindex, nofollow')

@section('content')
<x-breadcrumbs.index :items="[
    ['title' => 'Главная', 'url' => route('home')],
    ['title' => 'Оферта продажа', 'url' => null]
]" />

<h1 class="visually-hidden">Оферта продажа</h1>

<section class="content">
    <div class="container">
        <h2 class="section-title">Оферта продажа</h2>

        <div class="politics-content oferta-content">
            {!! setting('oferta_prodazha_content') !!}
        </div>

    </div>
</section>
@endsection

@push('styles')
<style>
.oferta-download-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 20px;
    padding: 12px 24px;
    background: var(--color-text);
    color: #fff;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: opacity 0.2s;
}
.oferta-download-btn:hover {
    opacity: 0.85;
}
.oferta-content h3 {
    font-size: 22px;
    font-weight: 700;
    color: var(--color-text);
    margin: 30px 0 20px 0;
    line-height: 1.4;
}
.oferta-content h4 {
    font-size: 18px;
    font-weight: 600;
    color: var(--color-text);
    margin: 28px 0 12px 0;
    line-height: 1.4;
}
.oferta-content p {
    margin: 10px 0;
    line-height: 1.8;
    color: var(--color-muted);
}
.oferta-content a {
    color: var(--color-text);
    text-decoration: underline;
}
.oferta-footer {
    margin-top: 40px;
    padding-top: 30px;
    border-top: 1px solid rgba(0,0,0,0.1);
}
</style>
@endpush
