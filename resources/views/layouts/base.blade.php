<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    {{-- SEO Meta Tags --}}
    <title>@yield('title', 'WoodStream - Винтажная мебель и предметы интерьера')</title>
    <meta name="description" content="@yield('description', 'WoodStream - магазин винтажной мебели и предметов интерьера. Уникальные вещи с историей для вашего дома.')">
    <meta name="keywords" content="@yield('keywords', 'винтажная мебель, мебель для дома, предметы интерьера, декор')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    @hasSection('robots')<meta name="robots" content="@yield('robots')">@endif
    
    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('og_url', url()->current())">
    <meta property="og:title" content="@yield('og_title', 'WoodStream - Винтажная мебель и предметы интерьера')">
    <meta property="og:description" content="@yield('og_description', 'WoodStream - магазин винтажной мебели и предметов интерьера')">
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.jpg'))">
    <meta property="og:site_name" content="WoodStream">
    <meta property="og:locale" content="ru_RU">
    
    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:url" content="@yield('twitter_url', url()->current())">
    <meta property="twitter:title" content="@yield('twitter_title', 'WoodStream - Винтажная мебель и предметы интерьера')">
    <meta property="twitter:description" content="@yield('twitter_description', 'WoodStream - магазин винтажной мебели и предметов интерьера')">
    <meta name="twitter:image" content="@yield('twitter_image', asset('images/og-default.jpg'))">
    
    <link rel="shortcut icon" href="{{ asset('images/icons/logo.svg') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('fonts/stylesheet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/swiper-bundle.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fancybox.css') }}">
    <link rel="stylesheet" href="{{ asset('css/search-dropdown.css') }}">
    <link rel="stylesheet" href="{{ asset('css/main.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('css/modal-promo.css') }}?v={{ time() }}">
    <link rel="stylesheet" href="{{ asset('css/chat-widget.css') }}?v={{ time() }}">
    
    @stack('styles')
    @stack('structured_data')
	<script type="text/javascript">
		(function(m,e,t,r,i,k,a){
			m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
			m[i].l=1*new Date();
			for (var j = 0; j < document.scripts.length; j++) { if (document.scripts[j].src === r) { return; } }
			k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)
		})(window, document,'script','https://mc.yandex.ru/metrika/tag.js', 'ym');
		ym(31212421, 'init', {webvisor:true, clickmap:true, accurateTrackBounce:true, trackLinks:true});
	</script>
	<noscript><div><img src="https://mc.yandex.ru/watch/31212421" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
</head>
<body>
    {{-- Hidden SEO heading hierarchy --}}
    <div style="position:absolute;left:-9999px;top:-9999px;width:1px;height:1px;overflow:hidden;">
        <h5>Винтажная мебель</h5>
        <h6>Предметы интерьера</h6>
    </div>
    <style>.visually-hidden{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;}</style>
    
    <div class="wrapper">
        @include('components.header')
        
        <main class="main">
            @yield('content')
        </main>
        
        @include('components.footer')
    </div>
    
    @include('components.modals')
    @include('components.whatsapp-button')
    @include('components.chat-widget')
    @include('components.cookie-banner')
    
    <script src="{{ asset('js/swiper-bundle.min.js') }}"></script>
    <script src="{{ asset('js/fancybox.umd.js') }}"></script>
    <script src="{{ asset('js/main.js') }}"></script>
    @stack('scripts')
</body>
</html>

