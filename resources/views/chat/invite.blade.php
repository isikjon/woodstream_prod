<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Приватный чат — {{ $inviteLink->name }}</title>
    <style>
        :root {
            --tg-bg: #d8e4ef;
            --tg-card: #ffffff;
            --tg-border: #d2deea;
            --tg-shadow: 0 24px 50px rgba(22, 43, 68, 0.2);
            --tg-text: #17212b;
            --tg-muted: #708499;
            --tg-incoming: #ffffff;
            --tg-outgoing: #dff5c8;
            --tg-primary: #3390ec;
            --tg-primary-dark: #2a79c8;
            --tg-system: #eaf0f6;
            --tg-system-text: #5c6f82;
            --tg-input: #f7fbff;
            --tg-progress: #41a7ff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Segoe UI", -apple-system, BlinkMacSystemFont, "Helvetica Neue", Arial, sans-serif;
            color: var(--tg-text);
            background-color: var(--tg-bg);
            background-image:
                radial-gradient(circle at 16px 16px, rgba(114, 151, 184, 0.1) 2px, transparent 2.6px),
                radial-gradient(circle at 62px 46px, rgba(114, 151, 184, 0.09) 2px, transparent 2.6px),
                radial-gradient(circle at 24px 76px, rgba(114, 151, 184, 0.08) 1.8px, transparent 2.4px),
                linear-gradient(180deg, #dce7f2 0%, #d6e1ec 100%);
            background-size: 90px 90px, 120px 120px, 150px 150px, 100% 100%;
            display: flex;
            align-items: stretch;
            justify-content: center;
            padding: 14px;
        }

        .tg-shell {
            width: min(980px, 100%);
            min-height: calc(100vh - 28px);
            background: rgba(247, 251, 255, 0.9);
            background: color-mix(in srgb, #f7fbff 85%, transparent);
            border: 1px solid #c7d5e3;
            border-radius: 18px;
            box-shadow: var(--tg-shadow);
            overflow: hidden;
            display: flex;
            flex-direction: column;
            backdrop-filter: blur(4px);
        }

        .tg-header {
            height: 72px;
            background: linear-gradient(180deg, #f2f8ff 0%, #ebf4fe 100%);
            border-bottom: 1px solid #d7e2ee;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 16px;
        }

        .tg-header__avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(145deg, #4fb8ff 0%, #2a86ff 100%);
            color: #fff;
            display: grid;
            place-items: center;
            font-weight: 700;
            font-size: 18px;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.2);
            flex-shrink: 0;
        }

        .tg-header__meta {
            min-width: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .tg-header__title {
            margin: 0;
            font-size: 17px;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tg-header__status {
            font-size: 13px;
            color: var(--tg-muted);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tg-header__group {
            font-size: 12px;
            color: #4e647b;
            background: #dfebf7;
            border: 1px solid #c8d9ea;
            border-radius: 999px;
            padding: 6px 10px;
            max-width: 260px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .tg-chat {
            flex: 1;
            min-height: 0;
            display: flex;
            flex-direction: column;
            background:
                radial-gradient(circle at 10% 15%, rgba(88, 120, 148, 0.09) 0, rgba(88, 120, 148, 0.09) 2px, transparent 2.5px) 0 0 / 110px 110px,
                radial-gradient(circle at 72% 80%, rgba(88, 120, 148, 0.08) 0, rgba(88, 120, 148, 0.08) 2px, transparent 2.4px) 0 0 / 130px 130px,
                linear-gradient(180deg, #dce7f3 0%, #d8e3ef 100%);
        }

        .messages {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 10px;
            scroll-behavior: smooth;
        }

        .messages::-webkit-scrollbar {
            width: 8px;
        }

        .messages::-webkit-scrollbar-thumb {
            background: rgba(76, 105, 131, 0.3);
            border-radius: 999px;
        }

        .tg-empty {
            margin: auto;
            padding: 10px 12px;
            border-radius: 10px;
            font-size: 13px;
            color: #607488;
            background: rgba(244, 249, 255, 0.88);
            border: 1px solid rgba(194, 212, 230, 0.9);
        }

        .tg-empty[hidden] {
            display: none;
        }

        .message {
            max-width: min(560px, 86%);
            display: flex;
            flex-direction: column;
            gap: 4px;
            animation: message-in 0.18s ease-out;
        }

        .message--visitor {
            align-self: flex-end;
            align-items: flex-end;
        }

        .message--manager {
            align-self: flex-start;
            align-items: flex-start;
        }

        .message--system {
            align-self: center;
            max-width: 90%;
            animation: none;
        }

        .bubble {
            position: relative;
            border-radius: 14px;
            padding: 10px 12px;
            border: 1px solid rgba(159, 176, 192, 0.45);
            background: var(--tg-incoming);
            box-shadow: 0 1px 1px rgba(20, 41, 63, 0.06);
            line-height: 1.38;
            font-size: 15px;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .message--visitor .bubble {
            background: var(--tg-outgoing);
            border-color: rgba(130, 164, 120, 0.45);
        }

        .message--visitor .bubble::after,
        .message--manager .bubble::after {
            content: "";
            position: absolute;
            bottom: 0;
            width: 10px;
            height: 10px;
        }

        .message--visitor .bubble::after {
            right: -8px;
            clip-path: polygon(0 0, 100% 100%, 0 100%);
            background: var(--tg-outgoing);
            border-right: 1px solid rgba(130, 164, 120, 0.4);
            border-bottom: 1px solid rgba(130, 164, 120, 0.38);
        }

        .message--manager .bubble::after {
            left: -8px;
            clip-path: polygon(100% 0, 100% 100%, 0 100%);
            background: var(--tg-incoming);
            border-left: 1px solid rgba(159, 176, 192, 0.4);
            border-bottom: 1px solid rgba(159, 176, 192, 0.38);
        }

        .message--system .bubble {
            background: var(--tg-system);
            color: var(--tg-system-text);
            border-color: #cfdae6;
            border-radius: 999px;
            font-size: 13px;
            padding: 6px 10px;
        }

        .message--system .bubble::after {
            display: none;
        }

        .message-time {
            font-size: 12px;
            color: #6f8498;
            padding: 0 4px;
        }

        .attachment-list {
            margin-top: 8px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .message-image {
            max-width: min(280px, 100%);
            border-radius: 10px;
            border: 1px solid rgba(151, 171, 190, 0.5);
            display: block;
            object-fit: cover;
            background: #edf4fb;
        }

        .message-file {
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #1f4a7a;
            font-size: 13px;
            background: rgba(234, 243, 252, 0.9);
            border: 1px solid #c8daec;
            border-radius: 10px;
            padding: 7px 10px;
        }

        .message-file:hover {
            background: rgba(225, 238, 252, 0.95);
        }

        .composer {
            border-top: 1px solid #cad8e6;
            background: linear-gradient(180deg, #f5faff 0%, #eff6fe 100%);
            padding: 10px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .name-row {
            display: flex;
            gap: 8px;
        }

        .name-row input {
            flex: 1;
            border: 1px solid #c6d7e8;
            border-radius: 11px;
            padding: 9px 12px;
            font: inherit;
            background: var(--tg-input);
            outline: none;
        }

        .name-row input:focus {
            border-color: #89bdf3;
            box-shadow: 0 0 0 3px rgba(51, 144, 236, 0.16);
        }

        .name-row button {
            border: 1px solid #b4d2ef;
            border-radius: 11px;
            background: #e7f2ff;
            color: #215f99;
            padding: 0 14px;
            font-weight: 600;
            cursor: pointer;
        }

        .upload-progress {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #4d6985;
            padding: 0 2px;
        }

        .upload-progress[hidden] {
            display: none;
        }

        .upload-progress__track {
            height: 6px;
            border-radius: 999px;
            background: #d7e7f7;
            flex: 1;
            overflow: hidden;
            min-width: 0;
        }

        .upload-progress__bar {
            width: 0;
            height: 100%;
            background: linear-gradient(90deg, #2e92ef 0%, #51b5ff 100%);
            transition: width 0.14s linear;
        }

        .files {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(130px, 1fr));
            gap: 8px;
        }

        .files:empty {
            display: none;
        }

        .file-card {
            position: relative;
            border: 1px solid #c5d8eb;
            background: #f5faff;
            border-radius: 12px;
            overflow: hidden;
            min-height: 88px;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
        }

        .file-card__thumb {
            position: absolute;
            inset: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .file-card__meta {
            position: relative;
            z-index: 1;
            background: linear-gradient(180deg, rgba(21, 35, 53, 0) 0%, rgba(21, 35, 53, 0.65) 80%);
            color: #fff;
            padding: 24px 8px 8px;
            font-size: 11px;
            display: flex;
            flex-direction: column;
            gap: 2px;
        }

        .file-card:not(.file-card--image) .file-card__meta {
            background: transparent;
            color: #32557a;
            padding: 10px 8px 8px;
        }

        .file-card__name {
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .file-card__remove {
            position: absolute;
            top: 6px;
            right: 6px;
            z-index: 2;
            width: 24px;
            height: 24px;
            border: none;
            border-radius: 999px;
            background: rgba(19, 31, 48, 0.6);
            color: #fff;
            font-size: 14px;
            line-height: 1;
            cursor: pointer;
        }

        .composer-row {
            display: flex;
            align-items: flex-end;
            gap: 8px;
        }

        .icon-btn,
        .send-btn {
            width: 40px;
            height: 40px;
            border: none;
            border-radius: 50%;
            display: grid;
            place-items: center;
            cursor: pointer;
            flex-shrink: 0;
            transition: transform 0.12s ease, background-color 0.2s ease;
        }

        .icon-btn {
            background: #e7f2ff;
            color: #2b6ea8;
            border: 1px solid #bfd7ed;
        }

        .icon-btn:hover {
            transform: translateY(-1px);
            background: #dff0ff;
        }

        .send-btn {
            background: var(--tg-primary);
            color: #fff;
            box-shadow: 0 6px 14px rgba(51, 144, 236, 0.26);
        }

        .send-btn:hover {
            background: var(--tg-primary-dark);
            transform: translateY(-1px);
        }

        .send-btn:disabled,
        .icon-btn:disabled,
        .name-row button:disabled {
            opacity: 0.55;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .send-btn__spinner {
            display: none;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid rgba(255, 255, 255, 0.3);
            border-top-color: #fff;
            animation: spin 0.7s linear infinite;
        }

        .send-btn.is-loading .send-btn__icon {
            display: none;
        }

        .send-btn.is-loading .send-btn__spinner {
            display: inline-block;
        }

        .input-wrap {
            flex: 1;
            background: #fff;
            border: 1px solid #c3d7ea;
            border-radius: 16px;
            padding: 7px 12px;
            box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.42);
        }

        .input-wrap textarea {
            width: 100%;
            min-height: 24px;
            max-height: 140px;
            border: none;
            outline: none;
            resize: none;
            font: inherit;
            line-height: 1.35;
            background: transparent;
            color: #17212b;
        }

        .input-wrap textarea::placeholder {
            color: #7f93a8;
        }

        @keyframes message-in {
            from {
                opacity: 0;
                transform: translateY(8px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        @media (max-width: 768px) {
            body {
                padding: 0;
            }

            .tg-shell {
                width: 100%;
                min-height: 100vh;
                border-radius: 0;
                border: none;
                box-shadow: none;
            }

            .tg-header {
                padding: 10px 12px;
            }

            .tg-header__group {
                display: none;
            }

            .messages {
                padding: 12px;
            }

            .message {
                max-width: 92%;
            }

            .composer {
                padding: 8px;
                gap: 7px;
            }

            .name-row {
                gap: 6px;
            }

            .name-row button {
                padding: 0 10px;
                font-size: 13px;
            }

            .files {
                grid-template-columns: repeat(auto-fill, minmax(112px, 1fr));
                gap: 6px;
            }
        }
    </style>
</head>
<body>
<div class="tg-shell">
    <header class="tg-header">
        <div class="tg-header__avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($inviteLink->name, 0, 1)) }}</div>
        <div class="tg-header__meta">
            <h1 class="tg-header__title" id="chat-title">{{ $inviteLink->name }}</h1>
            <div class="tg-header__status" id="chat-status">Подключение...</div>
        </div>
        @if(!empty($inviteLink->chat_group))
            <div class="tg-header__group">{{ $inviteLink->chat_group }}</div>
        @endif
    </header>

    <div class="tg-chat">
        <main class="messages" id="messages" aria-live="polite">
            <div class="tg-empty" id="empty-state">Чат готов. Напишите сообщение, и менеджер увидит его сразу.</div>
        </main>

        <footer class="composer">
            <div class="name-row">
                <input type="text" id="visitor-name" placeholder="Ваше имя">
                <button id="save-name" type="button">Сохранить имя</button>
            </div>

            <div class="upload-progress" id="upload-progress" hidden>
                <div class="upload-progress__track">
                    <div class="upload-progress__bar" id="upload-progress-bar"></div>
                </div>
                <span id="upload-progress-text">0%</span>
            </div>

            <div class="files" id="files-preview"></div>

            <div class="composer-row">
                <button class="icon-btn" id="attach-btn" type="button" aria-label="Прикрепить файлы">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M7 13.5L14.2 6.3a3.5 3.5 0 115 5L9.5 21a5 5 0 11-7-7L13 3.5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <input id="files-input" type="file" multiple hidden>

                <div class="input-wrap">
                    <textarea id="message-input" rows="1" placeholder="Сообщение"></textarea>
                </div>

                <button class="send-btn" id="send-btn" type="button" aria-label="Отправить">
                    <svg class="send-btn__icon" width="18" height="18" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 12.5l17.5-8-4.8 17.5-3.5-7-9.2-2.5z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="send-btn__spinner" aria-hidden="true"></span>
                </button>
            </div>
        </footer>
    </div>
</div>

<script>
const state = {
    token: @json($inviteToken),
    requireName: @json((bool) $inviteLink->require_name),
    conversationId: null,
    pendingFiles: [],
    pollTimer: null,
    startPromise: null,
    isLoadingMessages: false,
    isSending: false,
};

const storageNameKey = `ext_chat_name:${state.token}`;
const storageConversationKey = `ext_chat_conversation:${state.token}`;

const els = {
    title: document.getElementById('chat-title'),
    status: document.getElementById('chat-status'),
    messages: document.getElementById('messages'),
    emptyState: document.getElementById('empty-state'),
    messageInput: document.getElementById('message-input'),
    visitorName: document.getElementById('visitor-name'),
    filesInput: document.getElementById('files-input'),
    filesPreview: document.getElementById('files-preview'),
    attachBtn: document.getElementById('attach-btn'),
    sendBtn: document.getElementById('send-btn'),
    saveName: document.getElementById('save-name'),
    uploadProgress: document.getElementById('upload-progress'),
    uploadProgressBar: document.getElementById('upload-progress-bar'),
    uploadProgressText: document.getElementById('upload-progress-text'),
};

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text ?? '';
    return div.innerHTML;
}

function setStatus(text) {
    els.status.textContent = text;
}

function getVisitorName() {
    return (els.visitorName.value || '').trim();
}

function saveVisitorName(name) {
    localStorage.setItem(storageNameKey, name);
}

function loadSavedState() {
    const savedName = localStorage.getItem(storageNameKey);
    if (savedName) {
        els.visitorName.value = savedName;
    }

    const savedConversationId = localStorage.getItem(storageConversationKey);
    if (savedConversationId) {
        const parsed = parseInt(savedConversationId, 10);
        if (!Number.isNaN(parsed) && parsed > 0) {
            state.conversationId = parsed;
        }
    }
}

function saveConversationId(id) {
    state.conversationId = id;
    localStorage.setItem(storageConversationKey, String(id));
}

function updateEmptyState() {
    const hasMessages = !!els.messages.querySelector('.message');
    els.emptyState.hidden = hasMessages;
}

function formatBytes(bytes) {
    if (!Number.isFinite(bytes) || bytes <= 0) {
        return '0 B';
    }
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unitIndex = 0;
    while (size >= 1024 && unitIndex < units.length - 1) {
        size /= 1024;
        unitIndex += 1;
    }
    const precision = size >= 10 || unitIndex === 0 ? 0 : 1;
    return `${size.toFixed(precision)} ${units[unitIndex]}`;
}

function isImageFile(file) {
    return (file && typeof file.type === 'string' && file.type.startsWith('image/'));
}

function updateComposerState() {
    const hasText = !!(els.messageInput.value || '').trim();
    const hasFiles = state.pendingFiles.length > 0;
    els.sendBtn.disabled = state.isSending || (!hasText && !hasFiles);
    els.attachBtn.disabled = state.isSending;
    els.filesInput.disabled = state.isSending;
    els.saveName.disabled = state.isSending;
}

function setSendingState(isSending) {
    state.isSending = isSending;
    els.sendBtn.classList.toggle('is-loading', isSending);
    if (!isSending) {
        setUploadProgress(null);
    }
    updateComposerState();
}

function setUploadProgress(percent) {
    if (typeof percent !== 'number' || Number.isNaN(percent)) {
        els.uploadProgress.hidden = true;
        els.uploadProgressBar.style.width = '0%';
        els.uploadProgressText.textContent = '0%';
        return;
    }

    const bounded = Math.max(0, Math.min(100, Math.round(percent)));
    els.uploadProgress.hidden = false;
    els.uploadProgressBar.style.width = `${bounded}%`;
    els.uploadProgressText.textContent = `${bounded}%`;
}

function clearPendingFiles() {
    state.pendingFiles.forEach((entry) => {
        if (entry.previewUrl) {
            URL.revokeObjectURL(entry.previewUrl);
        }
    });
    state.pendingFiles = [];
    els.filesInput.value = '';
    renderFilesPreview();
}

function renderFilesPreview() {
    if (state.pendingFiles.length === 0) {
        els.filesPreview.innerHTML = '';
        updateComposerState();
        return;
    }

    els.filesPreview.innerHTML = state.pendingFiles.map((entry, index) => {
        const imageClass = entry.previewUrl ? ' file-card--image' : '';
        const thumbHtml = entry.previewUrl
            ? `<img class="file-card__thumb" src="${entry.previewUrl}" alt="${escapeHtml(entry.file.name)}">`
            : '';

        return `
            <div class="file-card${imageClass}">
                <button class="file-card__remove" type="button" data-remove-index="${index}" aria-label="Убрать файл">×</button>
                ${thumbHtml}
                <div class="file-card__meta">
                    <span class="file-card__name">${escapeHtml(entry.file.name)}</span>
                    <span>${escapeHtml(formatBytes(entry.file.size))}</span>
                </div>
            </div>
        `;
    }).join('');

    updateComposerState();
}

function removePendingFile(index) {
    const numericIndex = Number(index);
    if (!Number.isInteger(numericIndex) || numericIndex < 0 || numericIndex >= state.pendingFiles.length) {
        return;
    }

    const [removed] = state.pendingFiles.splice(numericIndex, 1);
    if (removed && removed.previewUrl) {
        URL.revokeObjectURL(removed.previewUrl);
    }

    renderFilesPreview();
}

function attachMessageContent(msg) {
    const text = escapeHtml(msg.message || '').replace(/\n/g, '<br>');
    let attachmentsHtml = '';

    if (msg.attachments && msg.attachments.length > 0) {
        attachmentsHtml = '<div class="attachment-list">';
        msg.attachments.forEach((att) => {
            if (att.type === 'image') {
                attachmentsHtml += `<a href="${att.url}" target="_blank" rel="noopener"><img class="message-image" src="${att.url}" alt="${escapeHtml(att.original_name || 'image')}"></a>`;
            } else {
                attachmentsHtml += `<a class="message-file" href="${att.url}" target="_blank" rel="noopener">📎 ${escapeHtml(att.original_name || 'Файл')} (${escapeHtml(att.size || '')})</a>`;
            }
        });
        attachmentsHtml += '</div>';
    }

    return `${text}${attachmentsHtml}`;
}

function appendMessage(msg) {
    if (!msg || typeof msg.id === 'undefined' || msg.id === null) {
        return;
    }

    const existing = els.messages.querySelector(`[data-msg-id="${msg.id}"]`);
    if (existing) {
        return;
    }

    const div = document.createElement('div');
    div.className = `message message--${msg.sender_type}`;
    div.setAttribute('data-msg-id', String(msg.id));

    if (msg.sender_type === 'system') {
        div.innerHTML = `<div class="bubble">${escapeHtml(msg.message || '')}</div>`;
        els.messages.appendChild(div);
        updateEmptyState();
        return;
    }

    const who = msg.sender_type === 'manager'
        ? (msg.manager && msg.manager.name ? msg.manager.name : 'Менеджер')
        : (getVisitorName() || 'Вы');

    div.innerHTML = `
        <div class="bubble">${attachMessageContent(msg)}</div>
        <div class="message-time">${escapeHtml(who)} · ${escapeHtml(msg.created_at || '')}</div>
    `;

    els.messages.appendChild(div);
    updateEmptyState();
}

function isNearBottom() {
    const threshold = 64;
    return (els.messages.scrollHeight - els.messages.scrollTop - els.messages.clientHeight) < threshold;
}

function scrollToBottom(force = false) {
    if (!force && !isNearBottom()) {
        return;
    }
    els.messages.scrollTop = els.messages.scrollHeight;
}

function renderMessages(messages) {
    const shouldForceScroll = !els.messages.querySelector('.message') || isNearBottom();
    messages.forEach((msg) => appendMessage(msg));
    scrollToBottom(shouldForceScroll);
}

function resizeTextarea() {
    els.messageInput.style.height = 'auto';
    const nextHeight = Math.min(140, Math.max(24, els.messageInput.scrollHeight));
    els.messageInput.style.height = `${nextHeight}px`;
}

async function startConversation(allowRetry = true) {
    if (state.startPromise) {
        return state.startPromise;
    }

    const name = getVisitorName();
    if (!state.conversationId && state.requireName && !name) {
        setStatus('Укажите имя, чтобы открыть чат');
        els.visitorName.focus();
        return false;
    }

    state.startPromise = (async () => {
        try {
            const startRequest = async () => {
                const response = await fetch('/api/external-chat/start', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        invite_token: state.token,
                        name: name || undefined,
                        conversation_id: state.conversationId || undefined,
                    }),
                });

                let data = {};
                try {
                    data = await response.json();
                } catch (_error) {
                    data = {};
                }

                return { response, data };
            };

            let { response, data } = await startRequest();

            if ((!response.ok || !data.success) && data.code === 'invite_conversation_mismatch' && allowRetry) {
                localStorage.removeItem(storageConversationKey);
                state.conversationId = null;
                ({ response, data } = await startRequest());
            }

            if (!response.ok || !data.success) {
                if (data.code === 'invite_name_required') {
                    setStatus('Нужно указать имя');
                    els.visitorName.focus();
                    return false;
                }
                setStatus('Ошибка доступа к чату');
                return false;
            }

            saveConversationId(data.conversation_id);
            if (data.conversation && data.conversation.chat_title) {
                els.title.textContent = data.conversation.chat_title;
            }

            if (data.manager && data.manager.name) {
                setStatus(`Менеджер: ${data.manager.name}`);
            } else {
                setStatus('Менеджер подключится');
            }

            if (name) {
                saveVisitorName(name);
            }

            return true;
        } catch (_error) {
            setStatus('Сеть недоступна, попробуйте снова');
            return false;
        } finally {
            state.startPromise = null;
        }
    })();

    return state.startPromise;
}

async function loadMessages() {
    if (!state.conversationId || state.isLoadingMessages) {
        return;
    }

    state.isLoadingMessages = true;
    try {
        const response = await fetch(`/api/external-chat/messages/${state.conversationId}?invite_token=${encodeURIComponent(state.token)}`);
        if (!response.ok) {
            return;
        }

        const data = await response.json();
        if (!data.success) {
            return;
        }

        renderMessages(data.messages || []);
    } finally {
        state.isLoadingMessages = false;
    }
}

function postWithProgress(url, formData) {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        xhr.open('POST', url, true);
        xhr.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name="csrf-token"]').content);

        xhr.upload.onprogress = (event) => {
            if (!event.lengthComputable) {
                return;
            }
            const progress = (event.loaded / event.total) * 100;
            setUploadProgress(progress);
        };

        xhr.onerror = () => reject(new Error('NETWORK_ERROR'));
        xhr.ontimeout = () => reject(new Error('TIMEOUT'));

        xhr.onload = () => {
            let data = {};
            try {
                data = JSON.parse(xhr.responseText || '{}');
            } catch (_error) {
                data = {};
            }

            resolve({
                ok: xhr.status >= 200 && xhr.status < 300,
                status: xhr.status,
                data,
            });
        };

        xhr.send(formData);
    });
}

async function sendMessage() {
    if (state.isSending) {
        return;
    }

    if (!state.conversationId) {
        const started = await startConversation();
        if (!started) {
            return;
        }
    }

    const messageText = (els.messageInput.value || '').trim();
    if (!messageText && state.pendingFiles.length === 0) {
        return;
    }

    setSendingState(true);
    const statusBeforeSend = els.status.textContent || '';
    setStatus('Отправка...');

    try {
        const formData = new FormData();
        formData.append('invite_token', state.token);
        formData.append('conversation_id', String(state.conversationId));
        formData.append('message', messageText);
        state.pendingFiles.forEach((entry) => formData.append('attachments[]', entry.file));

        const result = await postWithProgress('/api/external-chat/message', formData);

        if (!result.ok || !result.data || !result.data.success) {
            setStatus('Сообщение не отправлено');
            return;
        }

        els.messageInput.value = '';
        resizeTextarea();
        clearPendingFiles();
        appendMessage(result.data.message);
        scrollToBottom(true);

        setStatus(statusBeforeSend || 'Чат активен');

        await loadMessages();
    } catch (_error) {
        setStatus('Ошибка сети при отправке');
    } finally {
        setSendingState(false);
    }
}

function startPolling() {
    if (state.pollTimer) {
        clearInterval(state.pollTimer);
    }
    state.pollTimer = setInterval(loadMessages, 1500);
}

function handleFilesInputChange(event) {
    const files = Array.from(event.target.files || []).slice(0, 5);
    clearPendingFiles();

    state.pendingFiles = files.map((file) => ({
        file,
        previewUrl: isImageFile(file) ? URL.createObjectURL(file) : null,
    }));

    renderFilesPreview();
}

els.saveName.addEventListener('click', async () => {
    const name = getVisitorName();
    if (!name) {
        els.visitorName.focus();
        return;
    }

    saveVisitorName(name);
    const started = await startConversation();
    if (started) {
        await loadMessages();
        startPolling();
    }
});

els.visitorName.addEventListener('keydown', (event) => {
    if (event.key === 'Enter') {
        event.preventDefault();
        els.saveName.click();
    }
});

els.attachBtn.addEventListener('click', () => {
    if (!state.isSending) {
        els.filesInput.click();
    }
});

els.filesInput.addEventListener('change', handleFilesInputChange);

els.filesPreview.addEventListener('click', (event) => {
    const removeButton = event.target.closest('[data-remove-index]');
    if (!removeButton) {
        return;
    }
    removePendingFile(removeButton.getAttribute('data-remove-index'));
});

els.sendBtn.addEventListener('click', sendMessage);
els.messageInput.addEventListener('input', () => {
    resizeTextarea();
    updateComposerState();
});

els.messageInput.addEventListener('keydown', (event) => {
    if (event.key === 'Enter' && !event.shiftKey) {
        event.preventDefault();
        sendMessage();
    }
});

document.addEventListener('DOMContentLoaded', async () => {
    loadSavedState();
    resizeTextarea();
    updateComposerState();

    if (state.requireName && !state.conversationId && !getVisitorName()) {
        setStatus('Укажите имя, чтобы открыть чат');
        return;
    }

    const started = await startConversation();
    if (started) {
        await loadMessages();
        startPolling();
    }
});
</script>
</body>
</html>
