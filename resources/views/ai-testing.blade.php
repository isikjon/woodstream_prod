@extends('layouts.base')

@section('title', 'Тестирование ИИ Агента')

@section('content')
<div class="container" style="padding-top: 100px; padding-bottom: 100px; text-align: center;">
    <h1>Тестирование ИИ Агента (Qwen 2.5)</h1>
    <p style="margin-top: 20px; font-size: 1.1rem; color: #666;">
        На этой странице чат работает в режиме <b>ai_test</b>.<br>
        ИИ будет отвечать на каждое ваше сообщение.
    </p>
    
    <div style="margin-top: 40px;">
        <button type="button" class="btn btn--primary" onclick="ChatWidget.toggle()" style="padding: 15px 30px; font-size: 1.2rem; border-radius: 50px; background: #c5a367; color: white; border: none; cursor: pointer;">
            Открыть чат с ИИ
        </button>
    </div>
</div>

<script>
    // Принудительно ставим тип чата для тестирования
    window.addEventListener('DOMContentLoaded', function() {
        if (window.ChatWidget) {
            // Переопределяем метод получения данных для старта чата
            const originalGetStartData = window.ChatWidget.getStartData;
            window.ChatWidget.getStartData = function() {
                const data = originalGetStartData ? originalGetStartData.apply(window.ChatWidget) : {};
                data.chat_type = 'ai_test';
                return data;
            };
            
            // Если чат уже открыт или сессия есть, помечаем её как тестовую в localStorage (опционально)
            // Но лучше просто при старте передавать.
        }
    });
</script>
@endsection
