<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Чаты - WoodStream</title>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💬</text></svg>">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: #f0f2f5; height: 100vh; overflow: hidden; }
        
        .chat-app { display: flex; height: 100vh; }
        
        .sidebar { width: 350px; background: #fff; border-right: 1px solid #e5e5e5; display: flex; flex-direction: column; }
        .sidebar-header { padding: 16px; background: #2563eb; color: #fff; display: flex; justify-content: space-between; align-items: center; }
        .sidebar-header h1 { font-size: 18px; font-weight: 600; }
        .sidebar-header-right { display: flex; flex-direction: column; gap: 8px; align-items: flex-end; }
        .sidebar-create-btn { border: 1px solid rgba(255,255,255,0.35); background: rgba(255,255,255,0.18); color: #fff; border-radius: 12px; padding: 6px 10px; font-size: 12px; cursor: pointer; }
        .sidebar-create-btn:hover { background: rgba(255,255,255,0.28); }
        .sidebar-stats { display: flex; gap: 12px; font-size: 12px; }
        .sidebar-stats span { background: rgba(255,255,255,0.2); padding: 4px 8px; border-radius: 12px; }
        
        .sidebar-filters { padding: 12px; border-bottom: 1px solid #e5e5e5; display: flex; gap: 8px; flex-wrap: wrap; }
        .filter-btn { padding: 6px 12px; border: 1px solid #e5e5e5; background: #fff; border-radius: 16px; font-size: 13px; cursor: pointer; transition: all 0.2s; }
        .filter-btn.active { background: #2563eb; color: #fff; border-color: #2563eb; }
        .filter-btn:hover { border-color: #2563eb; }
        
        .conversations-list { flex: 1; overflow-y: auto; }
        .conversation-item { padding: 12px 16px; border-bottom: 1px solid #f0f0f0; cursor: pointer; transition: background 0.2s; display: flex; gap: 12px; }
        .conversation-item:hover { background: #f5f5f5; }
        .conversation-item.active { background: #e3f2fd; }
        .conversation-item.unread { background: #fff8e1; }
        
        .conv-avatar { width: 48px; height: 48px; background: #e0e0e0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #666; flex-shrink: 0; }
        .conv-info { flex: 1; min-width: 0; }
        .conv-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
        .conv-name { font-weight: 600; font-size: 14px; color: #1a1a1a; }
        .conv-time { font-size: 11px; color: #999; }
        .conv-preview { font-size: 13px; color: #666; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .conv-meta { display: flex; justify-content: space-between; align-items: center; margin-top: 4px; }
        .conv-product { font-size: 11px; color: #2563eb; }
        .conv-tags { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
        .conv-tag { font-size: 10px; padding: 2px 6px; border-radius: 10px; font-weight: 600; }
        .conv-tag--type { background: #eef2ff; color: #4338ca; }
        .conv-tag--group { background: #e0f2fe; color: #0c4a6e; }
        .conv-badge { background: #ef4444; color: #fff; font-size: 11px; padding: 2px 6px; border-radius: 10px; font-weight: 600; }
        
        .chat-area { flex: 1; display: flex; flex-direction: column; background: #fff; }
        .chat-header { padding: 16px; background: #fff; border-bottom: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center; }
        .chat-header-info h2 { font-size: 16px; font-weight: 600; margin-bottom: 4px; }
        .chat-header-info p { font-size: 13px; color: #666; }
        .chat-context-badges { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 6px; }
        .chat-context-badge { font-size: 11px; background: #eff6ff; color: #1d4ed8; border-radius: 12px; padding: 3px 8px; }
        .chat-header-actions { display: flex; gap: 8px; }
        .chat-header-actions button { padding: 8px 16px; border: 1px solid #e5e5e5; background: #fff; border-radius: 8px; cursor: pointer; font-size: 13px; transition: all 0.2s; }
        .chat-header-actions button:hover { background: #f5f5f5; }
        .chat-header-actions button.danger { color: #ef4444; border-color: #ef4444; }
        .chat-participants { display: flex; gap: 6px; flex-wrap: wrap; margin-top: 8px; }
        .chat-participant { font-size: 11px; background: #ecfeff; color: #155e75; border-radius: 999px; padding: 3px 10px; }
        .chat-participant img { width: 18px; height: 18px; border-radius: 50%; object-fit: cover; vertical-align: middle; margin-right: 6px; }
        .chat-events { margin-top: 8px; display: flex; flex-direction: column; gap: 4px; max-height: 120px; overflow-y: auto; }
        .chat-event { font-size: 11px; color: #475569; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 4px 8px; }
        
        .chat-messages { flex: 1; overflow-y: auto; padding: 20px; background: #f5f7fb; }
        .message { max-width: 400px; margin-bottom: 12px; width: fit-content; }
        .message.visitor { margin-right: auto; }
        .message.manager { margin-left: auto; }
        .message.system { margin: 0 auto; max-width: 100%; text-align: center; width: auto; }
        
        .message-content { padding: 10px 14px; border-radius: 16px; font-size: 14px; line-height: 1.4; word-wrap: break-word; }
        .message.visitor .message-content { background: #fff; border: 1px solid #e5e5e5; border-bottom-left-radius: 4px; }
        .message.manager .message-content { background: #2563eb; color: #fff; border-bottom-right-radius: 4px; }
        .message.system .message-content { background: #e5e5e5; color: #666; font-size: 12px; padding: 6px 12px; border-radius: 12px; display: inline-block; }
        .message-attachments { margin-top: 8px; display: flex; flex-direction: column; gap: 6px; }
        .message-attachments img { max-width: 220px; border-radius: 10px; border: 1px solid #e5e5e5; }
        .message-attachments a { color: inherit; text-decoration: underline; font-size: 12px; }
        
        .message-meta { font-size: 11px; color: #999; margin-top: 4px; padding: 0 4px; }
        .message.manager .message-meta { text-align: right; }
        .message-sender { font-weight: 500; color: #2563eb; }
        .message-status { display: inline-flex; align-items: center; gap: 5px; color: #5f6b7a; margin-left: 8px; }
        .message-status-dot { width: 8px; height: 8px; border-radius: 50%; background: #22c55e; display: inline-block; }
        
        .chat-input-area { padding: 16px; background: #fff; border-top: 1px solid #e5e5e5; }
        .manager-select { margin-bottom: 12px; display: flex; align-items: center; gap: 12px; }
        .manager-select label { font-size: 13px; color: #666; white-space: nowrap; }
        .manager-select select { flex: 1; padding: 8px 12px; border: 1px solid #e5e5e5; border-radius: 8px; font-size: 14px; }
        .attachments-preview { margin-bottom: 8px; display: none; gap: 8px; flex-wrap: wrap; }
        .attachment-chip { background: #eef2ff; color: #3730a3; border-radius: 999px; padding: 4px 10px; font-size: 12px; display: inline-flex; gap: 6px; align-items: center; }
        .attachment-chip button { border: none; background: transparent; color: #4338ca; cursor: pointer; font-size: 14px; line-height: 1; }
        .chat-input-wrapper { display: flex; gap: 12px; }
        .chat-input-wrapper input { flex: 1; padding: 12px 16px; border: 1px solid #e5e5e5; border-radius: 24px; font-size: 14px; outline: none; }
        .chat-input-wrapper input:focus { border-color: #2563eb; }
        .chat-input-wrapper button { padding: 12px 24px; background: #2563eb; color: #fff; border: none; border-radius: 24px; cursor: pointer; font-size: 14px; font-weight: 500; transition: background 0.2s; }
        .chat-input-wrapper button:hover { background: #1d4ed8; }
        .chat-input-wrapper button:disabled { background: #ccc; cursor: not-allowed; }
        .attach-label { display: inline-flex; align-items: center; justify-content: center; width: 44px; min-width: 44px; border-radius: 22px; border: 1px solid #e5e5e5; cursor: pointer; background: #fff; user-select: none; }
        .attach-label:hover { border-color: #2563eb; color: #2563eb; }
        
        .empty-state { flex: 1; display: flex; align-items: center; justify-content: center; color: #999; font-size: 16px; flex-direction: column; gap: 12px; }
        .empty-state svg { width: 64px; height: 64px; opacity: 0.3; }
        
        .date-divider { text-align: center; margin: 16px 0; }
        .date-divider span { background: #e5e5e5; color: #666; font-size: 11px; padding: 4px 12px; border-radius: 12px; }
        
        @media (max-width: 768px) {
            .sidebar { width: 100%; position: absolute; z-index: 10; transform: translateX(0); transition: transform 0.3s; }
            .sidebar.hidden { transform: translateX(-100%); }
            .chat-area { width: 100%; }
            .back-btn { display: block !important; }
        }
        .back-btn { display: none; padding: 8px; background: none; border: none; cursor: pointer; color: #2563eb; }
    </style>
</head>
<body>
    <div class="chat-app">
        <div class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <h1>💬 Чаты</h1>
                <div class="sidebar-header-right">
                    @if($isAdmin ?? false)
                    <button type="button" class="sidebar-create-btn" onclick="createInternalChat()">+ Внутренний чат</button>
                    @endif
                    <div class="sidebar-stats">
                        <span id="stats-total">0 активных</span>
                        <span id="stats-unread">0 непрочитанных</span>
                    </div>
                </div>
            </div>
            <div class="sidebar-filters">
                <button class="filter-btn active" data-status="active">Активные</button>
                <button class="filter-btn" data-status="unread">Непрочитанные</button>
                <button class="filter-btn" data-status="closed">Закрытые</button>
                <button class="filter-btn" data-status="all">Все</button>
            </div>
            <div class="conversations-list" id="conversations-list"></div>
        </div>
        
        <div class="chat-area" id="chat-area">
            <div class="empty-state" id="empty-state">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                </svg>
                <span>Выберите чат из списка</span>
            </div>
            
            <div id="chat-content" style="display: none; flex-direction: column; height: 100%;">
                <div class="chat-header">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <button class="back-btn" onclick="showSidebar()">← Назад</button>
                        <div class="chat-header-info">
                            <h2 id="chat-visitor-name">Гость</h2>
                            <p id="chat-visitor-info"></p>
                            <div id="chat-context-badges" class="chat-context-badges"></div>
                            <div id="chat-participants" class="chat-participants"></div>
                            <div id="chat-events" class="chat-events"></div>
                        </div>
                    </div>
                    <div class="chat-header-actions">
                        @if($isAdmin ?? false)
                        <button onclick="manageParticipants()">Участники</button>
                        @endif
                        <button onclick="closeCurrentChat()" class="danger">Закрыть чат</button>
                    </div>
                </div>
                
                <div id="product-card" style="display: none; padding: 16px; background: #fff; border-bottom: 1px solid #e5e5e5;">
                    <div style="display: flex; gap: 16px; align-items: center;">
                        <img id="product-image" src="" alt="" style="width: 80px; height: 80px; object-fit: cover; border-radius: 8px; border: 1px solid #e5e5e5;">
                        <div style="flex: 1;">
                            <h3 id="product-name" style="margin: 0 0 8px; font-size: 16px; font-weight: 600; color: #1a1a1a;"></h3>
                            <p id="product-model" style="margin: 0 0 4px; font-size: 13px; color: #666;"></p>
                            <p id="product-price" style="margin: 0 0 8px; font-size: 18px; font-weight: 600; color: #2563eb;"></p>
                            <a id="product-link" href="#" target="_blank" style="font-size: 13px; color: #2563eb; text-decoration: none;">Открыть товар →</a>
                        </div>
                    </div>
                </div>
                
                <div class="chat-messages" id="chat-messages"></div>
                
                <div class="chat-input-area" id="chat-input-area">
                    <div class="manager-select">
                        <label>Ответить от имени:</label>
                        <select id="manager-select">
                            @foreach($managers as $manager)
                                <option value="{{ $manager->id }}">{{ $manager->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div id="attachments-preview" class="attachments-preview"></div>
                    <div class="chat-input-wrapper">
                        <label class="attach-label" title="Прикрепить файлы">
                            <input type="file" id="chat-files" multiple style="display:none;" onchange="addAttachments(this.files)">
                            📎
                        </label>
                        <input type="text" id="message-input" placeholder="Введите сообщение..." onkeypress="if(event.key==='Enter')sendMessage()">
                        <button onclick="sendMessage()">Отправить</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        let currentConversationId = null;
        let currentStatus = 'active';
        let lastUnreadCount = -1;
        let lastMessageId = 0;
        let isSending = false;
        let pendingAttachments = [];
        let currentParticipants = [];
        let defaultInputAreaHtml = null;
        let typingPingTimer = null;
        let lastTypingPingAt = 0;
        const originalTitle = 'Чаты - WoodStream';
        const managersData = @json($managers->map(fn($m) => ['id' => $m->id, 'name' => $m->name])->values());
        const isAdmin = @json((bool)($isAdmin ?? false));
        const currentManagerId = @json($currentManagerId ?? null);
        
        const notificationSound = new Audio('data:audio/wav;base64,UklGRnoGAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQoGAACBhYqFbF1fdH2LkZeLgHVqYGJuf4ySk42CdWlfYW2AkJeUjoN3amBibX+QmJWSh3ttYmNtgJGZlpOIfHBkY219kJmXlZCEeW1lZW1+kJmYlpKHfHBnZm1+kJiYl5OIf3NpaW1+kJiYl5SJgHVram1+j5eXl5SJgXdtbG5+j5aWlpOJgnhvbW9/j5WWlZOJg3lwbnB/jpSUlJKIg3pxb3GAjpOTk5GHgntzc3KBjZGRkY+Gg3x1dHOCjI+Pj42FhH14dnWDi42NjYuEhX96eHeFiouLiomDhYB8enhniYmJiYeCgoF+fHt5iIaGhoWBgYKAgH59eoWDg4OCf4CChIKAfn18goCAgIB+foGEhIKBgH9+foCAgICAf3+ChYWDgoGAf3+AgICAgICBhYaFhIOCgYCAgICAgIGChoeGhYSDgoGBgYGBgYKDh4iHhoWEg4KCgoKCgoOEiImIh4aFhIODg4ODg4SFiYqJiIeGhYSEhISEhIWGiouKiYiHhoWFhYWFhYaHi4yLiomIh4aGhoaGhoeIjI2MiomIh4eHh4eHh4iJjY6NjIuKiYiIiIiIiImKjo+OjYyLioqJiYmJiYqLj5CPjo2Mi4uKioqKiouMkJGQj46NjIuLi4uLi4yNkZKRkI+OjYyMjIyMjI2OkpOSkZCPjo2NjY2NjY6PkpSSkpGQj46OjY2Njo6PkJSUk5KRkI+Ojo6Ojo+QkZWVlJOSkZCPj4+Pj5CRkpWWlZSTkpGQkJCQkJCSk5aXlpWUk5KRkZGRkZGSk5aYl5aVlJOSkpKSkpKTlJeYmJeWlZSTk5OTk5OUlZiZmZiXlpWUlJSUlJSVlpmam5mYl5aVlZWVlZWWl5qbm5qZmJeWlpaWlpaXmJucnJuamZiXl5eXl5eYmZydnZybmpmYmJiYmJiZmpudnp6dnJuamZmZmZmZmZqcnp+fnp2cm5qampqampsA');

        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                currentStatus = btn.dataset.status;
                loadConversations();
            });
        });

        function formatMoscowTime(date) {
            return new Intl.DateTimeFormat('ru-RU', {
                timeZone: 'Europe/Moscow',
                hour: '2-digit',
                minute: '2-digit'
            }).format(date);
        }
        
        function formatMoscowDate(date) {
            return new Intl.DateTimeFormat('ru-RU', {
                timeZone: 'Europe/Moscow',
                day: '2-digit',
                month: '2-digit',
                year: 'numeric'
            }).format(date);
        }

        function getChatTypeLabel(type) {
            switch (type) {
                case 'website_open': return 'Сайт';
                case 'external_private': return 'Приватный';
                case 'internal_group': return 'Внутренняя группа';
                case 'internal_dm': return 'Внутренний личный';
                case 'broadcast': return 'Лента';
                default: return type || '';
            }
        }

        function updateTitle(unreadCount) {
            if (unreadCount > 0) {
                document.title = `[${unreadCount}] ${originalTitle}`;
            } else {
                document.title = originalTitle;
            }
        }

        let lastNotificationTime = 0;
        function playNotificationSound() {
            const now = Date.now();
            if (now - lastNotificationTime < 2000) return;
            lastNotificationTime = now;
            try {
                notificationSound.currentTime = 0;
                notificationSound.play();
            } catch(e) {}
        }

        async function loadConversations() {
            try {
                const res = await fetch(`/chat-panel/conversations?status=${currentStatus}&scope=work`);
                const data = await res.json();
                
                const totalUnread = data.conversations.reduce((sum, c) => sum + c.unread_count, 0);
                
                if (lastUnreadCount >= 0 && totalUnread > lastUnreadCount) {
                    playNotificationSound();
                }
                lastUnreadCount = totalUnread;
                updateTitle(totalUnread);
                
                renderConversations(data.conversations);
            } catch (e) {
                console.error('Error loading conversations:', e);
            }
        }

        function renderConversations(conversations) {
            const list = document.getElementById('conversations-list');
            if (conversations.length === 0) {
                list.innerHTML = '<div class="empty-state" style="padding: 40px;">Нет чатов</div>';
                return;
            }
            
            list.innerHTML = conversations.map(c => {
                const visitorName = c.visitor_name && c.visitor_name !== 'Гость' ? c.visitor_name : 'Гость';
                const displayName = c.chat_title || visitorName;
                const chatType = getChatTypeLabel(c.chat_type);
                return `
                <div class="conversation-item ${c.unread_count > 0 ? 'unread' : ''} ${currentConversationId === c.id ? 'active' : ''}" 
                     onclick="openConversation(${c.id})">
                    <div class="conv-avatar">👤</div>
                    <div class="conv-info">
                        <div class="conv-header">
                            <span class="conv-name">${c.is_pinned ? '📌 ' : ''}${displayName}</span>
                            <span class="conv-time">${c.last_message_at || ''}</span>
                        </div>
                        <div class="conv-preview">${c.last_message || 'Нет сообщений'}</div>
                        <div class="conv-meta">
                            <div class="conv-tags">
                                ${chatType ? `<span class="conv-tag conv-tag--type">${chatType}</span>` : ''}
                                ${c.is_pinned ? `<span class="conv-tag conv-tag--group">Закреп</span>` : ''}
                                ${c.chat_group ? `<span class="conv-tag conv-tag--group">${c.chat_group}</span>` : ''}
                                ${c.participants && c.participants.length ? `<span class="conv-tag conv-tag--group">Участники: ${c.participants.length}</span>` : ''}
                                ${c.product_name ? `<span class="conv-product">📦 ${c.product_name.substring(0, 25)}...</span>` : ''}
                            </div>
                            ${c.unread_count > 0 ? `<span class="conv-badge">${c.unread_count}</span>` : ''}
                        </div>
                    </div>
                </div>
            `;
            }).join('');
        }

        async function openConversation(id) {
            currentConversationId = id;
            lastMessageId = 0;
            pendingAttachments = [];
            renderAttachmentsPreview();
            const filesInput = document.getElementById('chat-files');
            if (filesInput) filesInput.value = '';

            const inputArea = document.getElementById('chat-input-area');
            if (defaultInputAreaHtml === null && inputArea) {
                defaultInputAreaHtml = inputArea.innerHTML;
            }
            if (inputArea && defaultInputAreaHtml !== null && inputArea.innerHTML !== defaultInputAreaHtml) {
                inputArea.innerHTML = defaultInputAreaHtml;
            }
            bindMessageInputHandlers();
            
            document.getElementById('empty-state').style.display = 'none';
            document.getElementById('chat-content').style.display = 'flex';
            
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('hidden');
            }

            try {
                const res = await fetch(`/chat-panel/messages/${id}`);
                const data = await res.json();
                
                const headerName = data.conversation.chat_title || data.conversation.visitor_name || 'Гость';
                document.getElementById('chat-visitor-name').textContent = headerName;
                const managerSelectEl = document.getElementById('manager-select');
                if (managerSelectEl && data.conversation.manager_id) {
                    managerSelectEl.value = String(data.conversation.manager_id);
                }
                
                let info = [];
                if (data.conversation.visitor_phone) info.push(data.conversation.visitor_phone);
                if (data.conversation.manager_name) info.push('👩‍💼 ' + data.conversation.manager_name);
                document.getElementById('chat-visitor-info').textContent = info.join(' • ');

                const contextBadges = [];
                const chatType = getChatTypeLabel(data.conversation.chat_type);
                if (chatType) contextBadges.push(chatType);
                if (data.conversation.chat_group) contextBadges.push(data.conversation.chat_group);
                if (data.conversation.access_mode === 'invite_only') contextBadges.push('По ссылке');
                if (data.conversation.invite_url) contextBadges.push('Ссылка 2');
                document.getElementById('chat-context-badges').innerHTML = contextBadges
                    .map(label => `<span class="chat-context-badge">${label}</span>`)
                    .join('');
                renderParticipants(data.conversation.participants || []);
                renderEvents(data.conversation.events || []);


                if (data.conversation.status === 'closed') {
                    document.getElementById('chat-input-area').innerHTML = '<div style="text-align: center; padding: 20px; color: #999;">Чат закрыт</div>';
                }

                updateProductCard(data.conversation);

                renderMessages(data.messages);
                
                if (data.messages && data.messages.length > 0) {
                    lastMessageId = data.messages[data.messages.length - 1].id;
                }
                
                loadConversations();
            } catch (e) {
                console.error('Error loading messages:', e);
            }
        }

        function renderMessages(messages) {
            const container = document.getElementById('chat-messages');
            const existingIds = new Set(Array.from(container.querySelectorAll('[data-msg-id]')).map(el => el.getAttribute('data-msg-id')));
            
            let lastDate = '';
            const lastDateEl = container.querySelector('.date-divider:last-child');
            if (lastDateEl) {
                lastDate = lastDateEl.textContent.trim();
            }
            
            messages.forEach(m => {
                const msgId = m.id?.toString() || '';
                if (msgId && existingIds.has(msgId)) return;
                
                if (m.date && m.date !== lastDate) {
                    const dateDiv = document.createElement('div');
                    dateDiv.className = 'date-divider';
                    dateDiv.innerHTML = `<span>${m.date}</span>`;
                    container.appendChild(dateDiv);
                    lastDate = m.date;
                }
                
                appendMessageToChat(m);
            });

            syncRenderedMessageStatuses(messages);
            
            container.scrollTop = container.scrollHeight;
        }

        async function sendMessage() {
            if (isSending) return;
            
            const input = document.getElementById('message-input');
            const message = input.value.trim();
            const managerSelect = document.getElementById('manager-select');
            const managerId = isAdmin
                ? (managerSelect ? managerSelect.value : null)
                : (currentManagerId ? String(currentManagerId) : (managerSelect ? managerSelect.value : null));

            if ((!message && pendingAttachments.length === 0) || !currentConversationId || !managerId) return;

            isSending = true;
            const savedMessage = message;
            input.value = '';
            input.disabled = true;

            const tempId = 'temp_' + Date.now();
            const now = new Date();
            const tempMsg = {
                id: tempId,
                sender_type: 'manager',
                message: savedMessage || (pendingAttachments.length ? '📎 Файл' : ''),
                manager_name: managerSelect?.options?.[managerSelect.selectedIndex]?.text || 'Менеджер',
                created_at: formatMoscowTime(now),
                date: formatMoscowDate(now)
            };
            
            appendMessageToChat(tempMsg);

            try {
                const formData = new FormData();
                formData.append('message', message);
                formData.append('manager_id', managerId);
                pendingAttachments.forEach(file => formData.append('attachments[]', file));

                const res = await fetch(`/chat-panel/message/${currentConversationId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: formData
                });

                const data = await res.json();
                if (data.success && data.message) {
                    lastTypingPingAt = 0;
                    const container = document.getElementById('chat-messages');
                    const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
                    if (tempEl) {
                        tempEl.remove();
                    }
                    
                    appendMessageToChat(data.message);
                    lastMessageId = data.message.id;
                    pendingAttachments = [];
                    renderAttachmentsPreview();
                    const filesInput = document.getElementById('chat-files');
                    if (filesInput) filesInput.value = '';
                    
                    setTimeout(() => refreshCurrentChat(), 300);
                } else {
                    input.value = savedMessage;
                    const container = document.getElementById('chat-messages');
                    const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
                    if (tempEl) {
                        tempEl.remove();
                    }
                }
            } catch (e) {
                console.error('Error sending message:', e);
                input.value = savedMessage;
                const container = document.getElementById('chat-messages');
                const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
                if (tempEl) {
                    tempEl.remove();
                }
            } finally {
                isSending = false;
                input.disabled = false;
                input.focus();
            }
        }

        async function createInternalChat() {
            if (!isAdmin) {
                alert('Создавать группы может только администратор');
                return;
            }

            const title = (prompt('Название внутреннего чата:') || '').trim();
            if (!title) return;

            const group = (prompt('Группа / категория (необязательно):', 'Внутренние') || '').trim();

            const managerSelect = document.getElementById('manager-select');
            const managerId = managerSelect ? managerSelect.value : null;
            const listText = managersData.map(m => `${m.id}: ${m.name}`).join(', ');
            const participantInput = prompt(`Участники (ID через запятую). Доступные: ${listText}`, managerId || '');
            const participantIds = (participantInput || '')
                .split(',')
                .map(v => parseInt(v.trim(), 10))
                .filter(v => !Number.isNaN(v));

            try {
                const res = await fetch('/chat-panel/create-internal', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        chat_title: title,
                        chat_group: group || null,
                        manager_id: managerId || null,
                        manager_ids: participantIds
                    })
                });

                const data = await res.json();
                if (!data.success || !data.conversation) {
                    alert('Не удалось создать внутренний чат');
                    return;
                }

                await loadConversations();
                openConversation(data.conversation.id);
            } catch (e) {
                console.error('Error creating internal chat:', e);
                alert('Ошибка создания чата');
            }
        }

        function addAttachments(fileList) {
            const files = Array.from(fileList || []);
            pendingAttachments = pendingAttachments.concat(files).slice(0, 5);
            renderAttachmentsPreview();
        }

        function removeAttachment(index) {
            pendingAttachments.splice(index, 1);
            renderAttachmentsPreview();
        }

        function renderAttachmentsPreview() {
            const wrap = document.getElementById('attachments-preview');
            if (!wrap) return;

            if (pendingAttachments.length === 0) {
                wrap.style.display = 'none';
                wrap.innerHTML = '';
                return;
            }

            wrap.style.display = 'flex';
            wrap.innerHTML = pendingAttachments.map((file, idx) => `
                <span class="attachment-chip">${escapeHtml(file.name)} <button type="button" onclick="removeAttachment(${idx})">&times;</button></span>
            `).join('');
        }

        function renderParticipants(participants) {
            const wrap = document.getElementById('chat-participants');
            if (!wrap) return;
            currentParticipants = Array.isArray(participants) ? participants : [];
            if (!participants || participants.length === 0) {
                wrap.innerHTML = '';
                return;
            }

            wrap.innerHTML = participants
                .map(p => `<span class="chat-participant">${p.avatar_url ? `<img src="${escapeHtml(p.avatar_url)}" alt="">` : ''}${escapeHtml(p.name || '')}</span>`)
                .join('');
        }

        async function manageParticipants() {
            if (!isAdmin) {
                alert('Управлять участниками может только администратор');
                return;
            }

            if (!currentConversationId) return;

            const listText = managersData.map(m => `${m.id}: ${m.name}`).join(', ');
            const currentIds = currentParticipants.map(p => p.id).filter(Boolean).join(',');
            const raw = prompt(`Введите ID участников через запятую. Доступные: ${listText}`, currentIds);
            if (raw === null) return;

            const managerIds = raw
                .split(',')
                .map(v => parseInt(v.trim(), 10))
                .filter(v => !Number.isNaN(v));

            try {
                const res = await fetch(`/chat-panel/participants/${currentConversationId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ manager_ids: managerIds })
                });
                const data = await res.json();
                if (data.success) {
                    renderParticipants(data.participants || []);
                    loadConversations();
                }
            } catch (e) {
                console.error('Error updating participants:', e);
            }
        }

        function renderEvents(events) {
            const wrap = document.getElementById('chat-events');
            if (!wrap) return;

            if (!events || events.length === 0) {
                wrap.innerHTML = '';
                return;
            }

            wrap.innerHTML = events.map(event => {
                const actor = event.actor_name ? `${escapeHtml(event.actor_name)} · ` : '';
                const date = event.created_at ? escapeHtml(event.created_at) : '';
                const desc = escapeHtml(event.description || '');
                return `<div class=\"chat-event\">${actor}${desc}${date ? ` <span style=\"color:#94a3b8\">(${date})</span>` : ''}</div>`;
            }).join('');
        }
        
        function appendMessageToChat(msg) {
            const container = document.getElementById('chat-messages');
            const msgId = msg.id?.toString() || '';
            
            if (msgId && !msgId.startsWith('temp_')) {
                const existing = container.querySelector(`[data-msg-id="${msgId}"]`);
                if (existing) return;
            }
            
            let lastDate = '';
            const lastDateEl = container.querySelector('.date-divider:last-child');
            if (lastDateEl) {
                lastDate = lastDateEl.textContent.trim();
            }
            
            if (msg.date && msg.date !== lastDate) {
                const dateDiv = document.createElement('div');
                dateDiv.className = 'date-divider';
                dateDiv.innerHTML = `<span>${msg.date}</span>`;
                container.appendChild(dateDiv);
            }
            
            const div = document.createElement('div');
            div.className = `message ${msg.sender_type}`;
            if (msgId) {
                div.setAttribute('data-msg-id', msgId);
            }
            if (msgId && msgId.startsWith('temp_')) {
                div.setAttribute('data-temp-id', msgId);
            }

            let attachmentsHtml = '';
            if (msg.attachments && msg.attachments.length > 0) {
                attachmentsHtml = '<div class="message-attachments">';
                msg.attachments.forEach(att => {
                    if (att.type === 'image') {
                        attachmentsHtml += `<img src="${att.url}" alt="${att.name || 'image'}">`;
                    } else {
                        attachmentsHtml += `<a href="${att.url}" target="_blank" rel="noopener">${att.name || 'Файл'}</a>`;
                    }
                });
                attachmentsHtml += '</div>';
            }
            
            div.innerHTML = `
                <div class="message-content">${escapeHtml(msg.message || '')}${attachmentsHtml}</div>
                <div class="message-meta">
                    ${msg.sender_type === 'manager' && msg.manager_name ? `<span class="message-sender">${msg.manager_name}</span> • ` : ''}
                    ${msg.created_at}
                    ${msg.sender_type === 'manager' ? renderManagerMessageStatus(msg) : ''}
                </div>
            `;
            
            container.appendChild(div);
            container.scrollTop = container.scrollHeight;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function syncRenderedMessageStatuses(messages) {
            (messages || []).forEach(msg => {
                if (msg.sender_type !== 'manager' || !msg.id) return;

                const el = document.querySelector(`[data-msg-id="${msg.id}"]`);
                if (!el) return;

                const meta = el.querySelector('.message-meta');
                if (!meta) return;

                const senderPrefix = msg.manager_name ? `<span class="message-sender">${escapeHtml(msg.manager_name)}</span> • ` : '';
                meta.innerHTML = `${senderPrefix}${escapeHtml(msg.created_at || '')}${renderManagerMessageStatus(msg)}`;
            });
        }

        function renderManagerMessageStatus(msg) {
            const statusLabel = escapeHtml(msg.status_label || (msg.is_read ? 'Прочитано' : 'Доставлено'));
            const statusTime = escapeHtml(msg.status_time || msg.read_at || msg.created_at || '');
            return `<span class="message-status"><span class="message-status-dot"></span>${statusLabel}${statusTime ? ` ${statusTime}` : ''}</span>`;
        }

        function bindMessageInputHandlers() {
            const input = document.getElementById('message-input');
            if (!input || input.dataset.typingBound === '1') return;

            input.dataset.typingBound = '1';
            input.addEventListener('input', () => {
                if (!input.value.trim()) return;
                triggerTypingPing();
            });
        }

        function triggerTypingPing() {
            if (!currentConversationId) return;

            if (typingPingTimer) {
                clearTimeout(typingPingTimer);
            }

            typingPingTimer = setTimeout(() => {
                sendTypingPing();
            }, 120);
        }

        async function sendTypingPing() {
            if (!currentConversationId) return;

            const now = Date.now();
            if (now - lastTypingPingAt < 1500) return;
            lastTypingPingAt = now;

            const managerSelect = document.getElementById('manager-select');
            const managerId = isAdmin
                ? (managerSelect ? managerSelect.value : null)
                : (currentManagerId ? String(currentManagerId) : (managerSelect ? managerSelect.value : null));

            try {
                await fetch(`/chat-panel/typing/${currentConversationId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        manager_id: managerId || null
                    })
                });
            } catch (e) {}
        }

        async function closeCurrentChat() {
            if (!currentConversationId || !confirm('Закрыть этот чат?')) return;

            try {
                await fetch(`/chat-panel/close/${currentConversationId}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                
                currentConversationId = null;
                document.getElementById('empty-state').style.display = 'flex';
                document.getElementById('chat-content').style.display = 'none';
                renderParticipants([]);
                loadConversations();
            } catch (e) {
                console.error('Error closing chat:', e);
            }
        }

        async function loadStats() {
            try {
                const res = await fetch('/chat-panel/stats?scope=work');
                const data = await res.json();
                document.getElementById('stats-total').textContent = data.total + ' активных';
                document.getElementById('stats-unread').textContent = data.unread + ' непрочитанных';
            } catch (e) {}
        }

        function showSidebar() {
            document.getElementById('sidebar').classList.remove('hidden');
        }

        function startPolling() {
            loadConversations();
            loadStats();
            
            setInterval(() => {
                loadConversations();
                loadStats();
            }, 2000);
            
            setInterval(() => {
                refreshCurrentChat();
            }, 1000);
        }

        async function refreshCurrentChat() {
            if (!currentConversationId || isSending) return;
            
            try {
                const res = await fetch(`/chat-panel/messages/${currentConversationId}`);
                const data = await res.json();
                
                if (!data.success) return;
                
                if (data.conversation) {
                    const headerName = data.conversation.chat_title || data.conversation.visitor_name || 'Гость';
                    document.getElementById('chat-visitor-name').textContent = headerName;
                    const managerSelectEl = document.getElementById('manager-select');
                    if (managerSelectEl && data.conversation.manager_id) {
                        managerSelectEl.value = String(data.conversation.manager_id);
                    }
                    
                    let info = [];
                    if (data.conversation.visitor_phone) info.push(data.conversation.visitor_phone);
                    if (data.conversation.manager_name) {
                        info.push('👩‍💼 ' + data.conversation.manager_name);
                    }
                    document.getElementById('chat-visitor-info').textContent = info.join(' • ');

                    const contextBadges = [];
                    const chatType = getChatTypeLabel(data.conversation.chat_type);
                    if (chatType) contextBadges.push(chatType);
                    if (data.conversation.chat_group) contextBadges.push(data.conversation.chat_group);
                    if (data.conversation.access_mode === 'invite_only') contextBadges.push('По ссылке');
                    if (data.conversation.invite_url) contextBadges.push('Ссылка 2');
                    document.getElementById('chat-context-badges').innerHTML = contextBadges
                        .map(label => `<span class="chat-context-badge">${label}</span>`)
                        .join('');
                    renderParticipants(data.conversation.participants || []);
                    renderEvents(data.conversation.events || []);
                    
                    if (data.conversation.product_id) {
                        updateProductCard(data.conversation);
                    }
                }
                
                if (!data.messages || data.messages.length === 0) return;
                syncRenderedMessageStatuses(data.messages);
                
                const newMessages = data.messages.filter(m => m.id > lastMessageId);
                
                if (newMessages.length > 0) {
                    const visitorMessages = newMessages.filter(m => m.sender_type === 'visitor');
                    
                    if (visitorMessages.length > 0 && lastMessageId > 0) {
                        playNotificationSound();
                    }
                    
                    newMessages.forEach(m => appendMessageToChat(m));
                    
                    const lastMsg = data.messages[data.messages.length - 1];
                    lastMessageId = lastMsg.id;
                }
            } catch (e) {}
        }
        
        function updateProductCard(conversation) {
            const productCard = document.getElementById('product-card');
            if (conversation.product && conversation.product.id) {
                document.getElementById('product-image').src = conversation.product.image || '/images/placeholder.png';
                document.getElementById('product-image').onerror = function() {
                    this.src = '/images/placeholder.png';
                };
                document.getElementById('product-name').textContent = conversation.product.name || 'Товар';
                document.getElementById('product-model').textContent = conversation.product.model ? `Артикул: ${conversation.product.model}` : '';
                document.getElementById('product-price').textContent = conversation.product.price || '';
                document.getElementById('product-link').href = conversation.product.url || '#';
                productCard.style.display = 'block';
            } else if (conversation.product_id) {
                productCard.style.display = 'block';
                document.getElementById('product-name').textContent = conversation.product_name || 'Товар';
                document.getElementById('product-model').textContent = '';
                document.getElementById('product-price').textContent = '';
                document.getElementById('product-link').href = `/shop/${conversation.product_id}`;
            } else {
                productCard.style.display = 'none';
            }
        }

        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) {
                loadConversations();
            }
        });

        if (!isAdmin) {
            const managerSelect = document.getElementById('manager-select');
            if (managerSelect) {
                managerSelect.disabled = true;
            }
        }

        bindMessageInputHandlers();

        startPolling();
    </script>
</body>
</html>
