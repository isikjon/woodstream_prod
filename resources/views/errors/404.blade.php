<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="shortcut icon" href="{{ asset('images/icons/logo.svg') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('fonts/stylesheet.css') }}">
    <link rel="stylesheet" href="{{ asset('css/error-404.css') }}?v={{ time() }}">
    <title>404 - Страница не найдена</title>
</head>
<body>
    <div class="error-404">
        <div class="error-404__container">
            <div class="error-404__number">404</div>
            <h1 class="error-404__title">Страницы не найдена</h1>
            <p class="error-404__subtitle">Страница, на которую вы пытаетесь попасть была удалена или не существует, перейдите на главную страницу</p>
            <a href="{{ route('home') }}" class="error-404__button">На главную &gt;</a>
        </div>
    </div>
</body>
</html>

