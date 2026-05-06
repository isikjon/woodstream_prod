<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Чаты WoodStream</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f0f2f5;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        .login-card {
            width: min(420px, 100%);
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 12px 32px rgba(16, 24, 40, 0.12);
            padding: 36px 28px;
        }

        .title {
            font-size: 24px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 8px;
            text-align: center;
        }

        .subtitle {
            color: #64748b;
            font-size: 14px;
            text-align: center;
            margin-bottom: 24px;
        }

        .field { margin-bottom: 14px; }

        .field label {
            display: block;
            font-size: 13px;
            color: #334155;
            margin-bottom: 6px;
            font-weight: 600;
        }

        .field input {
            width: 100%;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 11px 12px;
            font-size: 15px;
            outline: none;
            transition: border-color .15s ease;
        }

        .field input:focus { border-color: #2563eb; }

        .submit-btn {
            width: 100%;
            margin-top: 8px;
            border: none;
            border-radius: 10px;
            padding: 12px;
            background: #2563eb;
            color: #fff;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .submit-btn:hover { background: #1d4ed8; }

        .error-msg {
            margin-top: 12px;
            font-size: 14px;
            color: #dc2626;
            text-align: center;
            min-height: 18px;
        }

        .hint {
            margin-top: 16px;
            font-size: 12px;
            color: #64748b;
            text-align: center;
            line-height: 1.35;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="title">Чаты WoodStream</div>
        <div class="subtitle">Вход по логину и паролю</div>

        <form method="POST" action="{{ route('chat-panel.login') }}">
            @csrf
            <div class="field">
                <label for="login">Логин</label>
                <input id="login" name="login" type="text" value="{{ old('login') }}" required autofocus>
            </div>
            <div class="field">
                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" required>
            </div>
            <button type="submit" class="submit-btn">Войти</button>
        </form>

        <div class="error-msg">
            @if($errors->any())
                {{ $errors->first() }}
            @elseif(!empty($error))
                {{ $error }}
            @endif
        </div>

        <div class="hint">
            Если логин новый, пользователь будет создан автоматически.<br>
            Сброс пароля выполняется администратором через админку.
        </div>
    </div>
</body>
</html>
