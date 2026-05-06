<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Woodstream Local Publisher</title>
    <style>
        :root {
            --bg: #f4efe6;
            --panel: #fffaf2;
            --panel-2: #f9f1e3;
            --text: #231815;
            --muted: #6e6258;
            --line: #ddcfbd;
            --accent: #9f3b2e;
            --accent-2: #c76839;
            --success: #2b7a4b;
            --warn: #b8741a;
            --danger: #9c2f2f;
            --shadow: 0 18px 48px rgba(79, 48, 28, 0.12);
        }

        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: "Helvetica Neue", Helvetica, Arial, sans-serif;
            color: var(--text);
            background:
                radial-gradient(circle at top left, rgba(199,104,57,.18), transparent 28%),
                radial-gradient(circle at top right, rgba(159,59,46,.10), transparent 22%),
                linear-gradient(180deg, #f8f2e8 0%, #f2eadf 100%);
        }

        .shell {
            max-width: 1480px;
            margin: 0 auto;
            padding: 28px;
        }

        .hero {
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }

        .hero-card, .panel {
            background: rgba(255,250,242,0.92);
            border: 1px solid var(--line);
            border-radius: 24px;
            box-shadow: var(--shadow);
            backdrop-filter: blur(8px);
        }

        .hero-card {
            padding: 28px;
        }

        .hero h1 {
            margin: 0 0 10px;
            font-size: 40px;
            line-height: 1;
            letter-spacing: -0.04em;
        }

        .hero p {
            margin: 0;
            color: var(--muted);
            font-size: 16px;
            line-height: 1.55;
        }

        .endpoint {
            margin-top: 18px;
            padding: 14px 16px;
            border-radius: 18px;
            background: var(--panel-2);
            border: 1px dashed var(--line);
            font-size: 14px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding: 22px;
        }

        .stat {
            padding: 16px;
            border-radius: 18px;
            background: rgba(255,255,255,0.55);
            border: 1px solid rgba(221,207,189,0.9);
        }

        .stat .label {
            display: block;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .stat .value {
            font-size: 28px;
            font-weight: 700;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            align-items: center;
            margin-bottom: 20px;
        }

        .toolbar .panel {
            padding: 14px;
        }

        .controls {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
        }

        .auto-sync-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: center;
            margin-top: 12px;
        }

        .auto-sync-status {
            font-size: 13px;
            color: var(--muted);
            padding: 0 4px;
        }

        .button {
            border: 0;
            border-radius: 14px;
            height: 44px;
            padding: 0 16px;
            font-weight: 700;
            cursor: pointer;
            transition: transform .15s ease, opacity .15s ease, box-shadow .15s ease;
            box-shadow: 0 8px 20px rgba(88, 49, 23, 0.12);
        }

        .button:hover { transform: translateY(-1px); }
        .button:disabled { opacity: .55; cursor: default; transform: none; }
        .button--primary { background: linear-gradient(135deg, var(--accent), var(--accent-2)); color: #fff; }
        .button--secondary { background: #fff; color: var(--text); border: 1px solid var(--line); }
        .button--success { background: var(--success); color: #fff; }
        .button--danger { background: var(--danger); color: #fff; }

        .layout {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(360px, .7fr);
            gap: 20px;
            align-items: start;
        }

        .queue-panel {
            padding: 16px;
        }

        .queue-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 8px 8px 16px;
        }

        .queue-header h2, .log-panel h2 {
            margin: 0;
            font-size: 20px;
            letter-spacing: -.03em;
        }

        .queue-grid {
            display: grid;
            gap: 14px;
        }

        .post-card {
            border: 1px solid var(--line);
            border-radius: 20px;
            background: rgba(255,255,255,.68);
            overflow: hidden;
        }

        .post-card--selected {
            border-color: var(--accent-2);
            box-shadow: inset 0 0 0 1px rgba(199,104,57,.22);
        }

        .post-main {
            display: grid;
            grid-template-columns: 176px minmax(0, 1fr);
            gap: 16px;
            padding: 16px;
        }

        .thumbs {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 6px;
            align-content: start;
        }

        .thumbs img, .thumb-empty {
            width: 100%;
            aspect-ratio: 1 / 1;
            object-fit: cover;
            border-radius: 14px;
            background: #e7dccf;
            border: 1px solid rgba(221,207,189,0.8);
        }

        .thumb-empty {
            display: grid;
            place-items: center;
            color: var(--muted);
            font-size: 13px;
            text-align: center;
            padding: 10px;
        }

        .post-topline {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 10px;
        }

        .post-heading {
            display: flex;
            gap: 12px;
            align-items: flex-start;
            min-width: 0;
        }

        .post-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .badge--pending { background: rgba(184,116,26,.12); color: var(--warn); }
        .badge--publishing { background: rgba(59,109,159,.12); color: #2d5b88; }
        .badge--verified { background: rgba(43,122,75,.12); color: var(--success); }
        .badge--failed { background: rgba(156,47,47,.12); color: var(--danger); }
        .badge--skipped { background: rgba(110,98,88,.12); color: var(--muted); }

        .verified-note {
            margin-top: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(43,122,75,.08);
            color: var(--success);
            font-size: 13px;
            font-weight: 700;
        }

        .platforms-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 10px 0 14px;
        }

        .platform-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            color: var(--muted);
            background: rgba(110,98,88,.08);
            border: 1px solid rgba(221,207,189,.9);
        }

        .platform-pill strong {
            color: var(--text);
        }

        .post-title {
            margin: 0;
            font-size: 20px;
            line-height: 1.15;
        }

        .post-text {
            margin: 0 0 14px;
            white-space: pre-wrap;
            color: #382b26;
            line-height: 1.5;
            font-size: 14px;
        }

        .post-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .post-footer {
            padding: 12px 16px 16px;
            border-top: 1px solid rgba(221,207,189,0.8);
            background: rgba(249,241,227,0.52);
        }

        .error-box {
            margin-top: 12px;
            padding: 12px 14px;
            border-radius: 14px;
            background: rgba(156,47,47,.08);
            color: var(--danger);
            font-size: 13px;
            white-space: pre-wrap;
        }

        .log-panel {
            padding: 18px;
            position: sticky;
            top: 20px;
        }

        .log-meta {
            margin: 10px 0 14px;
            color: var(--muted);
            font-size: 13px;
        }

        .log-box {
            min-height: 520px;
            max-height: 72vh;
            overflow: auto;
            margin: 0;
            padding: 16px;
            border-radius: 18px;
            background: #211815;
            color: #f4eee7;
            font: 12px/1.55 ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            white-space: pre-wrap;
            border: 1px solid rgba(0,0,0,.18);
        }

        .empty {
            padding: 42px 24px;
            text-align: center;
            color: var(--muted);
            border: 1px dashed var(--line);
            border-radius: 20px;
            background: rgba(255,255,255,.55);
        }

        .busy {
            position: fixed;
            right: 24px;
            bottom: 24px;
            padding: 14px 18px;
            border-radius: 16px;
            background: rgba(35,24,21,.92);
            color: #fff;
            box-shadow: var(--shadow);
            display: none;
        }

        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(35, 24, 21, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            z-index: 1000;
        }

        .modal-backdrop.is-open {
            display: flex;
        }

        .modal-card {
            width: min(760px, 100%);
            background: rgba(255,250,242,0.98);
            border: 1px solid var(--line);
            border-radius: 24px;
            box-shadow: var(--shadow);
            padding: 22px;
        }

        .modal-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 18px;
        }

        .modal-head h3 {
            margin: 0 0 6px;
            font-size: 24px;
            letter-spacing: -.03em;
        }

        .modal-head p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.5;
        }

        .config-form {
            display: grid;
            gap: 14px;
        }

        .config-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .field {
            display: grid;
            gap: 8px;
        }

        .field--full {
            grid-column: 1 / -1;
        }

        .field label {
            font-size: 13px;
            font-weight: 700;
            color: var(--muted);
        }

        .field input {
            width: 100%;
            height: 46px;
            border: 1px solid var(--line);
            border-radius: 14px;
            padding: 0 14px;
            font-size: 14px;
            color: var(--text);
            background: #fff;
        }

        .field small {
            color: var(--muted);
            font-size: 12px;
            line-height: 1.45;
        }

        .modal-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            margin-top: 8px;
        }

        .onboarding-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(35, 24, 21, 0.62);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 24px;
            z-index: 1100;
        }

        .onboarding-backdrop.is-open {
            display: flex;
        }

        .onboarding-card {
            width: min(980px, 100%);
            max-height: min(90vh, 920px);
            overflow: auto;
            background: rgba(255,250,242,0.98);
            border: 1px solid var(--line);
            border-radius: 28px;
            box-shadow: var(--shadow);
            padding: 24px;
        }

        .onboarding-head {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 16px;
            margin-bottom: 18px;
        }

        .eyebrow {
            margin-bottom: 8px;
            color: var(--accent);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .onboarding-head h2 {
            margin: 0 0 8px;
            font-size: 28px;
            letter-spacing: -.04em;
        }

        .onboarding-head p {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.55;
            max-width: 620px;
        }

        .onboarding-summary {
            min-width: 220px;
            padding: 14px 16px;
            border-radius: 18px;
            background: rgba(255,255,255,.78);
            border: 1px solid rgba(221,207,189,.92);
            font-size: 13px;
            color: var(--muted);
            line-height: 1.45;
        }

        .onboarding-summary strong {
            display: block;
            margin-bottom: 6px;
            color: var(--text);
            font-size: 16px;
        }

        .onboarding-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 18px;
        }

        .onboarding-section {
            padding: 18px;
            border-radius: 22px;
            background: rgba(255,255,255,.72);
            border: 1px solid rgba(221,207,189,.92);
        }

        .onboarding-section h3 {
            margin: 0 0 8px;
            font-size: 18px;
            letter-spacing: -.03em;
        }

        .onboarding-section p {
            margin: 0 0 14px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .checklist {
            display: grid;
            gap: 12px;
        }

        .check-item {
            padding: 14px;
            border-radius: 18px;
            background: rgba(249,241,227,.58);
            border: 1px solid rgba(221,207,189,.88);
        }

        .check-item-top {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: flex-start;
            margin-bottom: 6px;
        }

        .check-item-title {
            margin: 0;
            font-size: 15px;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        .check-item p {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .check-item-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 12px;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 96px;
            padding: 8px 12px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: .08em;
        }

        .status-pill--pass {
            background: rgba(43,122,75,.12);
            color: var(--success);
        }

        .status-pill--fail {
            background: rgba(156,47,47,.12);
            color: var(--danger);
        }

        .status-pill--manual {
            background: rgba(184,116,26,.12);
            color: var(--warn);
        }

        .onboarding-actions {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            justify-content: flex-end;
        }

        @media (max-width: 1120px) {
            .hero, .layout { grid-template-columns: 1fr; }
            .log-panel { position: static; }
            .onboarding-grid { grid-template-columns: 1fr; }
        }

        @media (max-width: 760px) {
            .shell { padding: 16px; }
            .post-main { grid-template-columns: 1fr; }
            .hero h1 { font-size: 32px; }
            .stats { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .config-grid { grid-template-columns: 1fr; }
            .onboarding-head { flex-direction: column; }
            .onboarding-summary { min-width: 0; width: 100%; }
        }
    </style>
</head>
<body>
    <div class="shell">
        <section class="hero">
            <div class="hero-card">
                <h1>Local Publisher</h1>
                <p>
                    Локальная панель для публикации Telegram-постов через VK и WhatsApp Desktop for Mac.
                    Сначала пост уходит в VK, потом в WhatsApp. Здесь видно очередь, статусы по шагам, число попыток и полный лог каждого запуска.
                </p>
                <div class="endpoint">
                    Telegram: <strong id="heroTelegramChannel">@{{ $publisherConfig['telegram_channel'] ?? 'woodstream' }}</strong><br>
                    VK: <strong id="heroVkChannel">{{ $publisherConfig['vk_channel_url_fragment'] ?? 'vk.com/im/channels/-237047880' }}</strong><br>
                    WhatsApp: <strong id="heroWhatsappChat">{{ $publisherConfig['whatsapp_chat_name'] ?? 'wood' }}</strong> <span style="color:var(--muted)">(Desktop for Mac, чат должен быть открыт)</span>
                </div>
            </div>
            <div class="hero-card stats" id="stats"></div>
        </section>

        <section class="toolbar">
            <div class="panel" style="flex:1 1 620px;">
                <div class="controls">
                    <button class="button button--primary" id="autoSyncButton">Автосинхронизация</button>
                    <button class="button button--success" id="autoPublishButton">Автопостинг</button>
                    <button class="button button--secondary" id="configButton">Настройки</button>
                </div>
                <div class="auto-sync-bar">
                    <span class="auto-sync-status" id="automationInfo">Фоновый режим загружается...</span>
                </div>
            </div>
        </section>

        <section class="layout">
            <div class="panel queue-panel">
                <div class="queue-header">
                    <h2>Очередь публикации</h2>
                    <span id="queueInfo" class="log-meta">Загрузка...</span>
                </div>
                <div class="queue-grid" id="queueGrid"></div>
            </div>

            <aside class="panel log-panel">
                <h2>Подробный лог</h2>
                <div class="log-meta" id="logMeta">Выбери пост или выполни действие, чтобы посмотреть лог.</div>
                <pre class="log-box" id="logBox">Лог пока пуст.</pre>
            </aside>
        </section>
    </div>

    <div class="busy" id="busyBox">Выполняю операцию...</div>
    <div class="onboarding-backdrop" id="preflightOverlay">
        <div class="onboarding-card">
            <div class="onboarding-head">
                <div>
                    <div class="eyebrow">Первый запуск</div>
                    <h2>Проверка окружения на этом Mac</h2>
                    <p>
                        Перед автономной работой убедись, что проект настроен локально: заполнены данные публикации,
                        установлены нужные приложения и выданы системные разрешения для автоматизации.
                    </p>
                </div>
                <div class="onboarding-summary" id="preflightSummary">
                    <strong>Проверяю окружение…</strong>
                    Статус проверки загружается.
                </div>
            </div>

            <div class="onboarding-grid">
                <section class="onboarding-section">
                    <h3>Обязательные проверки</h3>
                    <p>Без этих пунктов фоновый автопостинг не сможет стабильно работать.</p>
                    <div class="checklist" id="preflightChecks"></div>
                </section>

                <section class="onboarding-section">
                    <h3>Что сделать вручную</h3>
                    <p>Эти шаги нельзя надёжно проверить автоматически, но они обязательны для реальной публикации.</p>
                    <div class="checklist" id="preflightManual"></div>
                </section>
            </div>

            <div class="onboarding-actions">
                <button class="button button--secondary" type="button" id="preflightConfigButton">Открыть настройки</button>
                <button class="button button--secondary" type="button" id="preflightRecheckButton">Проверить снова</button>
                <button class="button button--primary" type="button" id="preflightCloseButton">Продолжить</button>
            </div>
        </div>
    </div>
    <div class="modal-backdrop" id="configModal">
        <div class="modal-card">
            <div class="modal-head">
                <div>
                    <h3>Настройки публикации</h3>
                    <p>Эти данные используются реальным пайплайном Telegram → VK → WhatsApp Desktop и сохраняются локально на этом Mac.</p>
                </div>
                <button class="button button--secondary" id="configCloseButton">Закрыть</button>
            </div>
            <form class="config-form" id="configForm">
                <div class="config-grid">
                    <div class="field">
                        <label for="configTelegramChannel">Telegram канал</label>
                        <input id="configTelegramChannel" name="telegram_channel" type="text" placeholder="woodstream" required>
                        <small>Без `@`. Отсюда берутся новые посты.</small>
                    </div>
                    <div class="field">
                        <label for="configWhatsappChatName">Название чата WhatsApp</label>
                        <input id="configWhatsappChatName" name="whatsapp_chat_name" type="text" placeholder="wood" required>
                        <small>Используется для лога и настройки. Нужный чат всё равно должен быть открыт в WhatsApp Desktop.</small>
                    </div>
                    <div class="field field--full">
                        <label for="configVkChannel">VK канал/чат</label>
                        <input id="configVkChannel" name="vk_channel_url_fragment" type="text" placeholder="vk.com/im/channels/-237047880" required>
                        <small>URL fragment канала/чата VK, куда публикуется пост.</small>
                    </div>
                    <div class="field field--full">
                        <label for="configTelegramBotToken">Telegram post bot token</label>
                        <input id="configTelegramBotToken" name="telegram_post_bot_token" type="text" placeholder="123456:ABC..." required>
                        <small>Бот должен быть админом канала, иначе оригинальные фото и текст не подтянутся нормально.</small>
                    </div>
                    <div class="field field--full">
                        <label for="configTelegramFetchChatId">Telegram fetch chat id</label>
                        <input id="configTelegramFetchChatId" name="telegram_fetch_chat_id" type="text" placeholder="5647814502" required>
                        <small>Чат/пользователь, куда бот может форвардить посты для скачивания оригинальных медиа.</small>
                    </div>
                </div>
                <div class="modal-actions">
                    <button class="button button--secondary" type="button" id="configCancelButton">Отмена</button>
                    <button class="button button--primary" type="submit" id="configSaveButton">Сохранить</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const routes = {
            queue: @json(route('local.vk-publisher.queue')),
            automationStatus: @json(route('local.vk-publisher.automation-status')),
            automationSettings: @json(route('local.vk-publisher.automation-settings')),
            configStatus: @json(route('local.vk-publisher.config-status')),
            configSettings: @json(route('local.vk-publisher.config-settings')),
            preflightStatus: @json(route('local.vk-publisher.preflight-status')),
            preflightAction: @json(route('local.vk-publisher.preflight-action')),
            logBase: @json(url('/local-vk-publisher/log')),
        };

        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const PREFLIGHT_DISMISS_KEY = 'woodstream-local-publisher.preflight.dismissed.v1';
        const state = {
            posts: [],
            selectedPostId: null,
            automation: @json($automationStatus ?? null),
            config: @json($publisherConfig ?? null),
            preflight: @json($preflightStatus ?? null),
            isBusy: false,
            queuePollTimerId: null,
            automationPollTimerId: null,
            preflightPollTimerId: null,
        };

        const els = {
            stats: document.getElementById('stats'),
            queueGrid: document.getElementById('queueGrid'),
            queueInfo: document.getElementById('queueInfo'),
            logBox: document.getElementById('logBox'),
            logMeta: document.getElementById('logMeta'),
            busyBox: document.getElementById('busyBox'),
            autoSyncButton: document.getElementById('autoSyncButton'),
            autoPublishButton: document.getElementById('autoPublishButton'),
            configButton: document.getElementById('configButton'),
            automationInfo: document.getElementById('automationInfo'),
            heroTelegramChannel: document.getElementById('heroTelegramChannel'),
            heroVkChannel: document.getElementById('heroVkChannel'),
            heroWhatsappChat: document.getElementById('heroWhatsappChat'),
            configModal: document.getElementById('configModal'),
            configForm: document.getElementById('configForm'),
            configCloseButton: document.getElementById('configCloseButton'),
            configCancelButton: document.getElementById('configCancelButton'),
            configSaveButton: document.getElementById('configSaveButton'),
            configTelegramChannel: document.getElementById('configTelegramChannel'),
            configTelegramBotToken: document.getElementById('configTelegramBotToken'),
            configTelegramFetchChatId: document.getElementById('configTelegramFetchChatId'),
            configVkChannel: document.getElementById('configVkChannel'),
            configWhatsappChatName: document.getElementById('configWhatsappChatName'),
            preflightOverlay: document.getElementById('preflightOverlay'),
            preflightSummary: document.getElementById('preflightSummary'),
            preflightChecks: document.getElementById('preflightChecks'),
            preflightManual: document.getElementById('preflightManual'),
            preflightConfigButton: document.getElementById('preflightConfigButton'),
            preflightRecheckButton: document.getElementById('preflightRecheckButton'),
            preflightCloseButton: document.getElementById('preflightCloseButton'),
        };

        bindEvents();
        startPolling();
        hydrateConfigForm();
        renderConfigSummary();
        renderAutomationStatus();
        renderPreflightStatus();
        refreshAutomationStatus({ silent: true });
        refreshPreflightStatus({ silent: true });
        refreshQueue();

        function bindEvents() {
            els.autoSyncButton.addEventListener('click', toggleAutoSync);
            els.autoPublishButton.addEventListener('click', toggleAutoPublish);
            els.configButton.addEventListener('click', openConfigModal);
            els.configCloseButton.addEventListener('click', closeConfigModal);
            els.configCancelButton.addEventListener('click', closeConfigModal);
            els.configForm.addEventListener('submit', saveConfig);
            els.preflightConfigButton.addEventListener('click', openPreflightConfig);
            els.preflightRecheckButton.addEventListener('click', recheckPreflight);
            els.preflightCloseButton.addEventListener('click', dismissPreflightOverlay);
            els.preflightChecks.addEventListener('click', handlePreflightActionClick);
            els.preflightManual.addEventListener('click', handlePreflightActionClick);
            els.configModal.addEventListener('click', (event) => {
                if (event.target === els.configModal) {
                    closeConfigModal();
                }
            });
        }

        async function refreshQueue(options = {}) {
            const { silent = false } = options;

            if (!silent) {
                setBusy(true, 'Обновляю очередь...');
            }

            try {
                const payload = await requestJson(routes.queue);
                state.posts = payload.posts || [];
                renderStats(payload.stats || {});
                renderQueue(state.posts);
                els.queueInfo.textContent = `Всего постов: ${state.posts.length}`;

                if (state.selectedPostId) {
                    const stillExists = state.posts.find(post => post.id === state.selectedPostId);
                    if (stillExists) {
                        await loadLog(state.selectedPostId);
                    }
                }
            } catch (error) {
                renderLog('Ошибка обновления очереди', String(error.message || error));
            } finally {
                if (!silent) {
                    setBusy(false);
                }
            }
        }

        async function refreshAutomationStatus(options = {}) {
            const { silent = false } = options;

            try {
                const payload = await requestJson(routes.automationStatus);
                state.automation = payload.status || null;
                renderAutomationStatus();
            } catch (error) {
                if (!silent) {
                    renderLog('Automation status', String(error.message || error));
                }
            }
        }

        async function refreshConfigStatus(options = {}) {
            const { silent = false } = options;

            try {
                const payload = await requestJson(routes.configStatus);
                state.config = payload.config || null;
                hydrateConfigForm();
                renderConfigSummary();
            } catch (error) {
                if (!silent) {
                    renderLog('Config status', String(error.message || error));
                }
            }
        }

        async function refreshPreflightStatus(options = {}) {
            const { silent = false } = options;

            try {
                const payload = await requestJson(routes.preflightStatus);
                state.preflight = payload.status || null;
                renderPreflightStatus();
            } catch (error) {
                if (!silent) {
                    renderLog('Preflight status', String(error.message || error));
                }
            }
        }

        async function updateAutomation(changes, busyText) {
            setBusy(true, busyText);
            try {
                const payload = await requestJson(routes.automationSettings, {
                    method: 'POST',
                    body: JSON.stringify(changes),
                });

                state.automation = payload.status || null;
                renderAutomationStatus();
                await refreshQueue({ silent: true });

                const settings = state.automation?.settings || {};
                const worker = state.automation?.worker || {};
                renderLog(
                    'Фоновый режим',
                    [
                        `Автосинхронизация: ${settings.auto_sync_enabled ? 'вкл' : 'выкл'}`,
                        `Автопостинг: ${settings.auto_publish_enabled ? 'вкл' : 'выкл'}`,
                        `Процесс: ${worker.running ? `запущен (PID ${worker.pid || '—'})` : 'остановлен'}`,
                        `Лог worker: ${worker.log_file || '—'}`,
                    ].join('\n')
                );
            } catch (error) {
                renderLog('Фоновый режим', String(error.message || error));
            } finally {
                setBusy(false);
            }
        }

        async function toggleAutoSync() {
            const enabled = !(state.automation?.settings?.auto_sync_enabled);
            await updateAutomation(
                { auto_sync_enabled: enabled },
                enabled ? 'Включаю автосинхронизацию...' : 'Выключаю автосинхронизацию...'
            );
        }

        async function toggleAutoPublish() {
            const enabled = !(state.automation?.settings?.auto_publish_enabled);
            await updateAutomation(
                { auto_publish_enabled: enabled },
                enabled ? 'Включаю автопостинг...' : 'Выключаю автопостинг...'
            );
        }

        function openConfigModal() {
            hydrateConfigForm();
            els.configModal.classList.add('is-open');
        }

        function openPreflightConfig() {
            openConfigModal();
        }

        function closeConfigModal() {
            els.configModal.classList.remove('is-open');
        }

        function hydrateConfigForm() {
            const config = state.config || {};
            els.configTelegramChannel.value = config.telegram_channel || '';
            els.configTelegramBotToken.value = config.telegram_post_bot_token || '';
            els.configTelegramFetchChatId.value = config.telegram_fetch_chat_id || '';
            els.configVkChannel.value = config.vk_channel_url_fragment || '';
            els.configWhatsappChatName.value = config.whatsapp_chat_name || '';
        }

        function renderConfigSummary() {
            const config = state.config || {};
            els.heroTelegramChannel.textContent = `@${config.telegram_channel || 'woodstream'}`;
            els.heroVkChannel.textContent = config.vk_channel_url_fragment || 'vk.com/im/channels/-237047880';
            els.heroWhatsappChat.textContent = config.whatsapp_chat_name || 'wood';
        }

        async function saveConfig(event) {
            event.preventDefault();

            const payload = {
                telegram_channel: els.configTelegramChannel.value.trim(),
                telegram_post_bot_token: els.configTelegramBotToken.value.trim(),
                telegram_fetch_chat_id: els.configTelegramFetchChatId.value.trim(),
                vk_channel_url_fragment: els.configVkChannel.value.trim(),
                whatsapp_chat_name: els.configWhatsappChatName.value.trim(),
            };

            setBusy(true, 'Сохраняю настройки...');
            try {
                const response = await requestJson(routes.configSettings, {
                    method: 'POST',
                    body: JSON.stringify(payload),
                });

                state.config = response.config || payload;
                hydrateConfigForm();
                renderConfigSummary();
                resetPreflightDismissal();
                await refreshPreflightStatus({ silent: true });
                closeConfigModal();
                renderLog('Настройки сохранены', [
                    `Telegram: @${state.config.telegram_channel || '—'}`,
                    `VK: ${state.config.vk_channel_url_fragment || '—'}`,
                    `WhatsApp: ${state.config.whatsapp_chat_name || '—'}`,
                ].join('\n'));
            } catch (error) {
                renderLog('Сохранение настроек', String(error.message || error));
            } finally {
                setBusy(false);
            }
        }

        async function recheckPreflight() {
            setBusy(true, 'Перепроверяю окружение...');
            try {
                await refreshConfigStatus({ silent: true });
                await refreshPreflightStatus({ silent: true });
                renderLog('Проверка окружения', state.preflight?.summary || 'Проверка завершена.');
            } finally {
                setBusy(false);
            }
        }

        function dismissPreflightOverlay() {
            rememberPreflightDismissal();
            renderPreflightStatus();
        }

        async function runPreflightAction(action) {
            setBusy(true, 'Открываю системное окно...');
            try {
                const payload = await requestJson(routes.preflightAction, {
                    method: 'POST',
                    body: JSON.stringify({ action }),
                });

                state.preflight = payload.status || state.preflight;
                renderPreflightStatus();
                renderLog('Первый запуск', payload.message || `Действие выполнено: ${action}`);
            } catch (error) {
                renderLog('Первый запуск', String(error.message || error));
                await refreshPreflightStatus({ silent: true });
            } finally {
                setBusy(false);
            }
        }

        function handlePreflightActionClick(event) {
            const uiActionButton = event.target.closest('[data-preflight-ui-action]');
            if (uiActionButton) {
                const action = uiActionButton.getAttribute('data-preflight-ui-action');
                if (action === 'open_config') {
                    openPreflightConfig();
                }
                return;
            }

            const actionButton = event.target.closest('[data-preflight-action]');
            if (!actionButton) {
                return;
            }

            const action = actionButton.getAttribute('data-preflight-action');
            if (action) {
                runPreflightAction(action);
            }
        }

        async function loadLog(postId) {
            state.selectedPostId = postId;
            renderQueue(state.posts);
            try {
                const payload = await requestJson(`${routes.logBase}/${encodeURIComponent(postId)}`);
                renderLog(
                    payload.log_file ? `Лог: ${payload.log_file}` : `Лог для ${postId}`,
                    payload.contents || 'Лог-файл для этого поста пока не найден.'
                );
            } catch (error) {
                renderLog(`Лог ${postId}`, String(error.message || error));
            }
        }

        function renderStats(stats) {
            const workerRunning = state.automation?.worker?.running ? 'yes' : 'no';
            const items = [
                ['Всего', stats.total || 0],
                ['Pending', stats.pending || 0],
                ['Publishing', stats.publishing || 0],
                ['Verified', stats.verified || 0],
                ['VK ok', stats.vk_verified || 0],
                ['WA ok', stats.wa_verified || 0],
                ['Failed', stats.failed || 0],
                ['Worker', workerRunning],
            ];

            els.stats.innerHTML = items.map(([label, value]) => `
                <div class="stat">
                    <span class="label">${escapeHtml(label)}</span>
                    <span class="value">${value}</span>
                </div>
            `).join('');
        }

        function renderQueue(posts) {
            if (!posts.length) {
                els.queueGrid.innerHTML = '<div class="empty">Очередь пока пустая. Автосинхронизация подтянет новые посты из Telegram каждые 60 секунд.</div>';
                return;
            }

            els.queueGrid.innerHTML = posts.map(post => {
                const title = firstMeaningfulLine(post.text) || post.tg_url || post.id;
                const thumbs = post.image_urls?.length
                    ? post.image_urls.slice(0, 4).map(src => `<img src="${src}" alt="">`).join('')
                    : '<div class="thumb-empty">Без локальных картинок</div>';
                const selectedClass = state.selectedPostId === post.id ? ' post-card--selected' : '';
                const verifiedNote = post.status === 'verified'
                    ? `<div class="verified-note">✓ Проверено после VK и WhatsApp${post.sent_at ? ` · ${escapeHtml(formatDate(post.sent_at))}` : ''}</div>`
                    : '';
                const vkPlatform = post.platforms?.vk || {};
                const waPlatform = post.platforms?.whatsapp || {};
                const platformsRow = `
                    <div class="platforms-row">
                        <span class="platform-pill"><strong>VK</strong> ${escapeHtml(vkPlatform.status || 'pending')}</span>
                        <span class="platform-pill"><strong>WA</strong> ${escapeHtml(waPlatform.status || 'pending')}</span>
                    </div>
                `;

                return `
                    <article class="post-card${selectedClass}" data-post-id="${escapeAttr(post.id)}">
                        <div class="post-main">
                            <div class="thumbs">${thumbs}</div>
                            <div>
                                <div class="post-topline">
                                    <div class="post-heading">
                                        <h3 class="post-title">${escapeHtml(title)}</h3>
                                    </div>
                                    <span class="badge badge--${escapeHtml(post.status)}">${escapeHtml(post.status)}</span>
                                </div>
                                <div class="post-meta">
                                    <span>ID: ${escapeHtml(post.tg_message_id ?? '—')}</span>
                                    <span>Попыток: ${escapeHtml(post.publish_attempts ?? 0)}</span>
                                    <span>Создан: ${escapeHtml(formatDate(post.created_at))}</span>
                                    <span>Последняя попытка: ${escapeHtml(formatDate(post.last_attempt_at))}</span>
                                </div>
                                ${platformsRow}
                                <p class="post-text">${escapeHtml(limitText(post.text || ''))}</p>
                                ${verifiedNote}
                                <div class="post-actions">
                                    <button class="button button--secondary" onclick="loadLog('${escapeAttr(post.id)}')">Открыть лог</button>
                                    ${post.tg_url ? `<a class="button button--secondary" href="${post.tg_url}" target="_blank" rel="noopener" style="text-decoration:none;display:inline-flex;align-items:center;">Открыть Telegram</a>` : ''}
                                </div>
                            </div>
                        </div>
                        ${(post.last_error) ? `<div class="post-footer"><div class="error-box">${escapeHtml(post.last_error)}</div></div>` : ''}
                    </article>
                `;
            }).join('');
        }

        async function requestJson(url, options = {}) {
            const response = await fetch(url, {
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                ...options,
            });

            const payload = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(payload.error || payload.message || `HTTP ${response.status}`);
            }

            return payload;
        }

        function renderLog(title, contents) {
            els.logMeta.textContent = title;
            els.logBox.textContent = contents || 'Лог пуст.';
        }

        function startPolling() {
            state.automationPollTimerId = window.setInterval(() => {
                if (!state.isBusy) {
                    refreshAutomationStatus({ silent: true });
                    refreshConfigStatus({ silent: true });
                    refreshPreflightStatus({ silent: true });
                }
            }, 5000);

            state.queuePollTimerId = window.setInterval(() => {
                if (!state.isBusy) {
                    refreshQueue({ silent: true });
                }
            }, 10000);
        }

        function renderAutomationStatus() {
            const settings = state.automation?.settings || {};
            const runtime = state.automation?.runtime || {};
            const worker = state.automation?.worker || {};

            setButtonMode(els.autoSyncButton, settings.auto_sync_enabled, 'button--primary');
            setButtonMode(els.autoPublishButton, settings.auto_publish_enabled, 'button--success');

            els.autoSyncButton.textContent = `Автосинхронизация: ${settings.auto_sync_enabled ? 'вкл' : 'выкл'}`;
            els.autoPublishButton.textContent = `Автопостинг: ${settings.auto_publish_enabled ? 'вкл' : 'выкл'}`;

            const parts = [
                worker.running ? `Фон: работает (PID ${worker.pid || '—'})` : 'Фон: остановлен',
                `Интервал: ${settings.interval_seconds || 60}с`,
            ];

            if (runtime.last_sync_at) {
                parts.push(`Последний sync: ${formatDate(runtime.last_sync_at)}${runtime.last_sync_ok === null ? '' : runtime.last_sync_ok ? ' · ok' : ' · fail'}`);
            }

            if (runtime.last_publish_at) {
                parts.push(`Последний publish: ${formatDate(runtime.last_publish_at)}${runtime.last_publish_ok === null ? '' : runtime.last_publish_ok ? ' · ok' : ' · fail'}`);
            }

            if (runtime.last_summary) {
                parts.push(runtime.last_summary);
            }

            if (runtime.last_error) {
                parts.push(`Ошибка: ${runtime.last_error}`);
            }

            els.automationInfo.textContent = parts.join(' · ');
        }

        function renderPreflightStatus() {
            const status = state.preflight || {
                ready: false,
                checks: [],
                manual_steps: [],
                summary: 'Проверка окружения ещё не выполнена.',
            };
            const checks = Array.isArray(status.checks) ? status.checks : [];
            const manualSteps = Array.isArray(status.manual_steps) ? status.manual_steps : [];
            const blocking = checks.filter(check => check.required && !check.passed);
            const ready = !!status.ready;
            const shouldShow = !ready || !isPreflightDismissed();

            els.preflightOverlay.classList.toggle('is-open', shouldShow);
            els.preflightSummary.innerHTML = `
                <strong>${ready ? 'Можно запускать' : `Нужно пройти ${blocking.length} шаг${pluralizeRu(blocking.length, ['', 'а', 'ов'])}`}</strong>
                ${escapeHtml(status.summary || '')}
            `;

            els.preflightChecks.innerHTML = checks.map(check => {
                const statusClass = check.passed ? 'pass' : 'fail';
                const statusLabel = check.passed ? 'OK' : 'Нужно';
                const uiActionButton = check.ui_action
                    ? `<button class="button button--secondary" type="button" data-preflight-ui-action="${escapeAttr(check.ui_action)}">${escapeHtml(check.ui_action_label || 'Открыть')}</button>`
                    : '';
                const actionButton = check.action
                    ? `<button class="button button--secondary" type="button" data-preflight-action="${escapeAttr(check.action)}">${escapeHtml(check.action_label || 'Открыть')}</button>`
                    : '';

                return `
                    <article class="check-item">
                        <div class="check-item-top">
                            <h4 class="check-item-title">${escapeHtml(check.title)}</h4>
                            <span class="status-pill status-pill--${statusClass}">${statusLabel}</span>
                        </div>
                        <p>${escapeHtml(check.description || '')}</p>
                        ${(uiActionButton || actionButton) ? `<div class="check-item-actions">${uiActionButton}${actionButton}</div>` : ''}
                    </article>
                `;
            }).join('');

            els.preflightManual.innerHTML = manualSteps.map(step => {
                const actionButton = step.action
                    ? `<button class="button button--secondary" type="button" data-preflight-action="${escapeAttr(step.action)}">${escapeHtml(step.action_label || 'Открыть')}</button>`
                    : '';

                return `
                    <article class="check-item">
                        <div class="check-item-top">
                            <h4 class="check-item-title">${escapeHtml(step.title)}</h4>
                            <span class="status-pill status-pill--manual">Вручную</span>
                        </div>
                        <p>${escapeHtml(step.description || '')}</p>
                        ${actionButton ? `<div class="check-item-actions">${actionButton}</div>` : ''}
                    </article>
                `;
            }).join('');
        }

        function setBusy(active, text = 'Выполняю операцию...') {
            state.isBusy = active;
            els.busyBox.style.display = active ? 'block' : 'none';
            els.busyBox.textContent = text;
            els.autoSyncButton.disabled = active;
            els.autoPublishButton.disabled = active;
            els.configButton.disabled = active;
            els.configCloseButton.disabled = active;
            els.configCancelButton.disabled = active;
            els.configSaveButton.disabled = active;
            els.preflightConfigButton.disabled = active;
            els.preflightRecheckButton.disabled = active;
            els.preflightCloseButton.disabled = active;
        }

        function setButtonMode(button, enabled, activeClass) {
            button.classList.remove('button--primary', 'button--secondary', 'button--success');
            button.classList.add(enabled ? activeClass : 'button--secondary');
        }

        function firstMeaningfulLine(text) {
            return String(text || '')
                .split('\n')
                .map(item => item.trim())
                .find(Boolean) || '';
        }

        function limitText(text) {
            const value = String(text || '').trim();
            return value.length > 360 ? `${value.slice(0, 360)}...` : value;
        }

        function formatDate(value) {
            if (!value) return '—';
            const date = new Date(value);
            return Number.isNaN(date.getTime()) ? value : date.toLocaleString('ru-RU');
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replaceAll('&', '&amp;')
                .replaceAll('<', '&lt;')
                .replaceAll('>', '&gt;')
                .replaceAll('"', '&quot;')
                .replaceAll("'", '&#039;');
        }

        function escapeAttr(value) {
            return escapeHtml(value).replaceAll('`', '&#096;');
        }

        function isPreflightDismissed() {
            try {
                return window.localStorage.getItem(PREFLIGHT_DISMISS_KEY) === '1';
            } catch (error) {
                return false;
            }
        }

        function rememberPreflightDismissal() {
            try {
                window.localStorage.setItem(PREFLIGHT_DISMISS_KEY, '1');
            } catch (error) {
                // ignore localStorage issues
            }
        }

        function resetPreflightDismissal() {
            try {
                window.localStorage.removeItem(PREFLIGHT_DISMISS_KEY);
            } catch (error) {
                // ignore localStorage issues
            }
        }

        function pluralizeRu(value, forms) {
            const abs = Math.abs(Number(value)) % 100;
            const last = abs % 10;

            if (abs > 10 && abs < 20) return forms[2];
            if (last > 1 && last < 5) return forms[1];
            if (last === 1) return forms[0];

            return forms[2];
        }

        window.loadLog = loadLog;
    </script>
</body>
</html>
