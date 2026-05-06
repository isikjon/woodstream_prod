<div id="chat-widget" class="chat-widget" style="display: none;">
    <button type="button" class="chat-widget__toggle" id="chat-toggle">
        <svg class="chat-widget__icon chat-widget__icon--chat" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
        <svg class="chat-widget__icon chat-widget__icon--close" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display: none;">
            <line x1="18" y1="6" x2="6" y2="18"></line>
            <line x1="6" y1="6" x2="18" y2="18"></line>
        </svg>
        <span class="chat-widget__badge" id="chat-badge" style="display: none;">0</span>
    </button>

    <div class="chat-widget__window" id="chat-window" style="display: none;">
        <div class="chat-widget__header">
            <div class="chat-widget__header-info">
                <div class="chat-widget__avatar">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                        <circle cx="12" cy="7" r="4"></circle>
                    </svg>
                </div>
                <div class="chat-widget__header-text">
                    <span class="chat-widget__title">Онлайн-консультант</span>
                    <span class="chat-widget__status" id="chat-status">Мы онлайн</span>
                </div>
            </div>
            <button type="button" class="chat-widget__minimize" id="chat-minimize">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                </svg>
            </button>
        </div>

        <div class="chat-widget__messages" id="chat-messages">
            <div class="chat-widget__welcome" id="chat-welcome">
                <div class="chat-widget__welcome-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                </div>
                <h3>Добро пожаловать!</h3>
                <p>Задайте нам вопрос, и мы ответим в ближайшее время</p>
            </div>
        </div>

        <div class="chat-widget__contact-form" id="chat-contact-form" style="display: none;">
            <p class="chat-widget__contact-text" style="font-weight: 600; margin-bottom: 12px;">Для продолжения общения укажите контакты</p>
            <input type="text" class="chat-widget__input" id="chat-visitor-name" placeholder="Ваше имя *" required>
            <input type="tel" class="chat-widget__input" id="chat-visitor-phone" placeholder="Телефон *" required>
            <button type="button" class="chat-widget__btn chat-widget__btn--primary" id="chat-save-contact">
                Продолжить общение
            </button>
        </div>

        <div class="chat-widget__attachments" id="chat-attachments" style="display: none;"></div>

        <div class="chat-widget__footer">
            <div class="chat-widget__input-wrapper">
                <input type="text" class="chat-widget__message-input" id="chat-input" placeholder="Введите сообщение...">
                <label class="chat-widget__attach">
                    <input type="file" id="chat-file" multiple accept="image/*,video/*,.pdf,.doc,.docx" style="display: none;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                    </svg>
                </label>
            </div>
            <button type="button" class="chat-widget__send" id="chat-send" disabled>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <line x1="22" y1="2" x2="11" y2="13"></line>
                    <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
                </svg>
            </button>
        </div>
    </div>
</div>

<!-- Модалка предпросмотра изображения -->
<div class="chat-preview-modal" id="chat-preview-modal" role="dialog" aria-modal="true">
    <button type="button" class="chat-preview-modal__close" id="chat-preview-close" aria-label="Закрыть">&times;</button>
    <img src="" alt="Предпросмотр" class="chat-preview-modal__img" id="chat-preview-img">
</div>

<script>
window.ChatWidget = {
    conversationId: null,
    inviteToken: null,
    isOpen: false,
    pendingFiles: [],
    lastMessageId: 0,
    unreadCount: 0,
    originalTitle: document.title,
    pollInterval: null,
    isSending: false,
    isInputBlocked: false,
    isConversationClosed: false,
    isLoadingMessages: false,
    audioContext: null,

    init() {
        this.initInviteContext();
        this.bindEvents();
        this.loadSavedConversation();
        this.checkExistingSession();
        this.startPolling();
        this.requestNotificationPermission();
        this.updateSendButton();

        if (localStorage.getItem(this.storageKey('chat_conversation_id'))) {
            const savedId = localStorage.getItem(this.storageKey('chat_conversation_id'));
            console.log('[CHAT] Loaded conversation from localStorage:', savedId);
        }
    },

    initInviteContext() {
        const explicitToken = (window.ChatInviteToken || '').toString().trim();
        const urlToken = new URLSearchParams(window.location.search).get('chat_token') || '';
        this.inviteToken = explicitToken || urlToken || null;

        if (this.isInviteMode()) {
            const titleEl = document.querySelector('.chat-widget__title');
            if (titleEl) {
                titleEl.textContent = 'Приватный чат';
            }

            const phoneInput = document.getElementById('chat-visitor-phone');
            if (phoneInput) {
                phoneInput.placeholder = 'Телефон (необязательно)';
            }
        }
    },

    isInviteMode() {
        return !!this.inviteToken;
    },

    storageKey(base) {
        return this.isInviteMode() ? `${base}:${this.inviteToken}` : base;
    },

    inviteQueryString() {
        return this.isInviteMode() ? `invite_token=${encodeURIComponent(this.inviteToken)}` : '';
    },

    withInviteQuery(url) {
        if (!this.isInviteMode()) return url;
        const sep = url.includes('?') ? '&' : '?';
        return `${url}${sep}${this.inviteQueryString()}`;
    },

    messagesUrl(markRead = false, conversationId = null) {
        const targetConversationId = conversationId || this.conversationId;
        return this.withInviteQuery(`/api/chat/messages/${targetConversationId}?mark_read=${markRead ? '1' : '0'}`);
    },

    getInviteName() {
        if (!this.isInviteMode()) return null;
        return localStorage.getItem(this.storageKey('chat_invite_name')) || null;
    },

    setInviteName(name) {
        if (!this.isInviteMode()) return;
        localStorage.setItem(this.storageKey('chat_invite_name'), name);
    },

    ensureInviteName() {
        if (!this.isInviteMode()) return null;
        let name = (this.getInviteName() || '').trim();
        if (name) return name;

        const asked = prompt('Введите ваше имя для приватного чата:');
        name = (asked || '').trim();
        if (!name) return null;

        this.setInviteName(name);
        return name;
    },

    loadSavedConversation() {
        const saved = localStorage.getItem(this.storageKey('chat_conversation_id'));
        const savedMsgId = localStorage.getItem(this.storageKey('chat_last_message_id'));
        if (saved) {
            const parsed = parseInt(saved);
            if (!isNaN(parsed)) this.conversationId = parsed;
        }
        if (savedMsgId) {
            const parsedId = parseInt(savedMsgId);
            if (!isNaN(parsedId)) this.lastMessageId = parsedId;
        }
    },

    saveConversation(id) {
        this.conversationId = id;
        localStorage.setItem(this.storageKey('chat_conversation_id'), id.toString());
    },

    saveLastMessageId(id) {
        this.lastMessageId = id;
        localStorage.setItem(this.storageKey('chat_last_message_id'), id.toString());
    },

    clearConversation() {
        this.conversationId = null;
        this.lastMessageId = 0;
        localStorage.removeItem(this.storageKey('chat_conversation_id'));
        localStorage.removeItem(this.storageKey('chat_last_message_id'));
        localStorage.removeItem(this.storageKey('chat_contact_saved'));
        localStorage.removeItem(this.storageKey('chat_contact_conversation_id'));
    },
    
    startPolling() {
        setInterval(() => {
            if (this.conversationId && !this.isSending && !this.isConversationClosed && !this.isLoadingMessages) {
                this.checkNewMessages();
            }
        }, 1000);
    },

    async checkNewMessages() {
        if (!this.conversationId || this.isSending || this.isLoadingMessages) return;
        
        try {
            const response = await fetch(this.messagesUrl(this.isOpen));
            const data = await response.json();
            
            if (!data.success) return;

            this.setTypingState(this.isAnyTyping(data), this.getTypingLabel(data));
            
            if (data.conversation) {
                if (data.conversation.status === 'closed') {
                    this.isConversationClosed = true;
                    if (this.isOpen) this.showClosedNotice();
                    return;
                }
                
                if (data.conversation.manager) {
                    this.updateManagerName(data.conversation.manager);
                }
            }

            if (!data.messages || data.messages.length === 0) return;

            this.syncMessageStatuses(data.messages);

            const newMessages = data.messages.filter(msg => msg.id > this.lastMessageId);
            
            if (newMessages.length > 0) {
                const managerMessages = newMessages.filter(msg => msg.sender_type === 'manager');
                
                if (managerMessages.length > 0 && this.lastMessageId > 0) {
                    this.playNotification();
                    if (!this.isOpen) {
                        this.unreadCount += managerMessages.length;
                        this.updateBadge();
                    }
                }

                newMessages.forEach(msg => this.appendMessage(msg));
                this.scrollToBottom();
                
                const lastMsg = data.messages[data.messages.length - 1];
                this.saveLastMessageId(lastMsg.id);
                
                if (data.conversation) {
                    const hasValidContact = this.isContactSatisfied(data.conversation);
                    const visitorMessages = data.messages.filter(m => m.sender_type === 'visitor');
                    
                    if (data.conversation.manager) {
                        this.updateManagerName(data.conversation.manager);
                    }
                    
                    if (hasValidContact) {
                        this.setContactInfoSaved();
                        this.unblockInput();
                        if (data.conversation.visitor_name) {
                            this.setVisitorName(data.conversation.visitor_name);
                            this.updateVisitorName(data.conversation.visitor_name);
                        }
                    } else if (visitorMessages.length >= 1 && !this.hasContactInfo()) {
                        this.showContactForm();
                        this.blockInput();
                    }
                }
            }
        } catch (e) {
            console.error('Poll error:', e);
        }
    },

    renderMessages(messages) {
        document.getElementById('chat-welcome').style.display = 'none';
        const container = document.getElementById('chat-messages');
        const existingIds = new Set(Array.from(container.querySelectorAll('[data-message-id]')).map(el => el.getAttribute('data-message-id')));
        
        messages.forEach(msg => {
            const msgId = msg.id?.toString();
            if (!msgId || !existingIds.has(msgId)) {
                this.appendMessage(msg);
            }
        });
        this.syncMessageStatuses(messages);
        this.scrollToBottom();
    },

    syncMessageStatuses(messages) {
        (messages || []).forEach(msg => {
            if (msg.sender_type !== 'visitor' || !msg.id) return;

            const el = document.querySelector(`[data-message-id="${msg.id}"]`);
            if (!el) return;

            const meta = el.querySelector('.chat-widget__message-time');
            if (meta) {
                meta.innerHTML = this.renderMessageMeta(msg);
            }
        });
    },

    // ── Web Audio API ──────────────────────────────────────────────────────────
    getAudioContext() {
        if (!this.audioContext) {
            this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
        }
        return this.audioContext;
    },

    playChime() {
        try {
            const ctx = this.getAudioContext();

            // Мастер-громкость
            const masterGain = ctx.createGain();
            masterGain.gain.setValueAtTime(1.0, ctx.currentTime);
            masterGain.connect(ctx.destination);

            const playTone = (freq, startTime, duration) => {
                const osc    = ctx.createOscillator();
                const gain   = ctx.createGain();

                // Лёгкий дисторшн для звонкости
                const wave   = ctx.createWaveShaper();
                const curve  = new Float32Array(256);
                for (let i = 0; i < 256; i++) {
                    const x = (i * 2) / 256 - 1;
                    curve[i] = (Math.PI + 200) * x / (Math.PI + 200 * Math.abs(x));
                }
                wave.curve = curve;

                osc.connect(wave);
                wave.connect(gain);
                gain.connect(masterGain);

                osc.type = 'sine';
                osc.frequency.setValueAtTime(freq, startTime);

                // Атака + затухание
                gain.gain.setValueAtTime(0, startTime);
                gain.gain.linearRampToValueAtTime(0.9, startTime + 0.015);
                gain.gain.exponentialRampToValueAtTime(0.001, startTime + duration);

                osc.start(startTime);
                osc.stop(startTime + duration + 0.05);
            };

            const now = ctx.currentTime;
            // Двойной "дзынь": C6 (1047 Гц) → G5 (784 Гц)
            playTone(1047, now,        0.55);
            playTone(784,  now + 0.30, 0.65);
        } catch (e) {
            console.warn('[CHAT] Audio error:', e);
        }
    },

    // ── Browser Notifications ──────────────────────────────────────────────────
    requestNotificationPermission() {
        if (!('Notification' in window)) return;
        if (Notification.permission === 'default') {
            // Запрашиваем при первом клике, чтобы браузер не заблокировал
            document.addEventListener('click', () => {
                Notification.requestPermission();
            }, { once: true });
        }
    },

    showBrowserNotification() {
        if (!('Notification' in window)) return;
        if (Notification.permission !== 'granted') return;
        if (document.hasFocus() && this.isOpen) return; // уже смотрит чат

        try {
            const n = new Notification('Новое сообщение', {
                body: 'Менеджер WoodStream ответил вам',
                icon: '/favicon.ico',
                tag: 'woodstream-chat',
                renotify: true,
            });
            setTimeout(() => n.close(), 5000);
            n.onclick = () => { window.focus(); if (!this.isOpen) this.toggle(); n.close(); };
        } catch (e) {}
    },

    // ── Общий метод уведомления ────────────────────────────────────────────────
    lastNotificationTime: 0,
    playNotification() {
        const now = Date.now();
        if (now - this.lastNotificationTime < 2000) return;
        this.lastNotificationTime = now;

        // 1. Звук (Web Audio API)
        this.playChime();

        // 2. Вибрация на мобиле (200мс — пауза 100мс — 200мс)
        if ('vibrate' in navigator) {
            navigator.vibrate([200, 100, 200]);
        }

        // 3. Системное уведомление браузера когда вкладка в фоне
        this.showBrowserNotification();
    },

    updateBadge() {
        const badge = document.getElementById('chat-badge');
        if (this.unreadCount > 0 && !this.isOpen) {
            badge.textContent = this.unreadCount;
            badge.style.display = 'flex';
            document.title = `[${this.unreadCount}] ${this.originalTitle}`;
        } else {
            badge.style.display = 'none';
            document.title = this.originalTitle;
        }
    },

    clearUnread() {
        this.unreadCount = 0;
        this.updateBadge();
    },

    bindEvents() {
        document.getElementById('chat-toggle').addEventListener('click', () => this.toggle());
        document.getElementById('chat-minimize').addEventListener('click', () => this.minimize());
        document.getElementById('chat-send').addEventListener('click', () => this.sendMessage());

        const input = document.getElementById('chat-input');

        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                this.sendMessage();
            }
        });

        input.addEventListener('input', () => this.updateSendButton());

        // Вставка изображения из буфера обмена (Ctrl+V)
        input.addEventListener('paste', (e) => {
            const items = (e.clipboardData || e.originalEvent.clipboardData).items;
            const imageItems = Array.from(items).filter(item => item.type.startsWith('image/'));
            if (imageItems.length === 0) return;
            e.preventDefault();
            const files = imageItems.map(item => item.getAsFile()).filter(Boolean);
            if (files.length > 0) {
                this.addFiles(files);
            }
        });

        document.getElementById('chat-file').addEventListener('change', (e) => this.handleFiles(e.target.files));
        document.getElementById('chat-save-contact').addEventListener('click', () => this.saveContact());

        // Клик на превью в зоне вложений — открыть модалку
        document.getElementById('chat-attachments').addEventListener('click', (e) => {
            const wrap = e.target.closest('.chat-widget__attachment-img-wrap');
            if (!wrap) return;
            const img = wrap.querySelector('img[data-src]');
            if (img) this.openPreviewModal(img.getAttribute('data-src'));
        });

        // Клик на изображения в истории сообщений — открыть модалку
        document.getElementById('chat-messages').addEventListener('click', (e) => {
            const img = e.target.closest('.chat-widget__msg-img');
            if (img) {
                e.preventDefault();
                this.openPreviewModal(img.getAttribute('data-full') || img.src);
            }
        });

        // Закрытие модалки
        document.getElementById('chat-preview-close').addEventListener('click', () => this.closePreviewModal());
        document.getElementById('chat-preview-modal').addEventListener('click', (e) => {
            if (e.target === e.currentTarget) this.closePreviewModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') this.closePreviewModal();
        });
    },

    openPreviewModal(src) {
        const modal = document.getElementById('chat-preview-modal');
        const img   = document.getElementById('chat-preview-img');
        img.src = src;
        modal.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    },

    closePreviewModal() {
        const modal = document.getElementById('chat-preview-modal');
        modal.classList.remove('is-open');
        document.body.style.overflow = '';
    },

    updateSendButton() {
        const input = document.getElementById('chat-input');
        const sendBtn = document.getElementById('chat-send');
        const hasText = input && input.value.trim().length > 0;
        const hasFiles = this.pendingFiles && this.pendingFiles.length > 0;
        if (sendBtn) {
            sendBtn.disabled = !(hasText || hasFiles);
        }
    },

    _scrollY: 0,

    toggle() {
        this.isOpen = !this.isOpen;
        const win = document.getElementById('chat-window');

        if (this.isOpen) {
            // Фиксируем страницу на мобилке — запоминаем текущий скролл
            if (window.innerWidth <= 768) {
                this._scrollY = window.scrollY;
                document.body.style.top = `-${this._scrollY}px`;
            }
            document.body.classList.add('chat-open');
            win.classList.remove('chat-widget__window--closing');
            win.style.display = 'flex';
            requestAnimationFrame(() => win.classList.add('chat-widget__window--open'));
            this.clearUnread();
            if (!this.conversationId) {
                this.startConversation();
            } else if (this.isConversationClosed) {
                this.loadMessages();
                setTimeout(() => this.showClosedNotice(), 400);
            } else {
                this.loadMessages();
                setTimeout(() => this.checkContactRequirement(), 500);
            }
        } else {
            document.body.classList.remove('chat-open');
            // Восстанавливаем скролл после снятия position:fixed
            if (window.innerWidth <= 768) {
                document.body.style.top = '';
                window.scrollTo(0, this._scrollY);
            }
            win.classList.remove('chat-widget__window--open');
            win.classList.add('chat-widget__window--closing');
            const onDone = () => {
                win.removeEventListener('animationend', onDone);
                if (!this.isOpen) {
                    win.classList.remove('chat-widget__window--closing');
                    win.style.display = 'none';
                }
            };
            win.addEventListener('animationend', onDone);
            setTimeout(() => {
                if (!this.isOpen && win.style.display !== 'none') {
                    win.classList.remove('chat-widget__window--closing');
                    win.style.display = 'none';
                }
            }, 500);
        }
    },

    minimize() {
        this.toggle();
    },

    async startConversation() {
        try {
            let conversationId = this.conversationId;
            
            if (conversationId) {
                const checkResponse = await fetch(this.messagesUrl(this.isOpen, conversationId));
                const checkData = await checkResponse.json();
                
                if (checkData.success && checkData.conversation) {
                    if (checkData.conversation.status === 'closed') {
                        this.clearConversation();
                        conversationId = null;
                    } else {
                        const assignedManager = checkData.conversation.manager;
                        if (assignedManager) {
                            this.updateManagerName(assignedManager);
                        }
                        
                        if (this.isContactSatisfied(checkData.conversation)) {
                            this.setContactInfoSaved();
                            this.unblockInput();
                        }
                        
                        this.loadMessages();
                        return;
                    }
                }
            }

            const inviteName = this.ensureInviteName();
            if (this.isInviteMode() && !inviteName) {
                return;
            }

            const response = await fetch('/api/chat/start', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    name: inviteName || undefined,
                    product_id: this.getProductId(),
                    product_name: this.getProductName(),
                    invite_token: this.inviteToken || undefined,
                })
            });

            const data = await response.json();
            if (data.success) {
                this.saveConversation(data.conversation_id);
                if (data.manager) {
                    this.updateManagerName(data.manager);
                }
                
                if (this.isContactSatisfied(data.conversation)) {
                    this.setContactInfoSaved();
                    this.unblockInput();
                }

                this.loadMessages();
            } else if (data.code === 'invite_name_required') {
                alert('Для входа в этот чат нужно указать имя.');
            } else if (data.code === 'invite_conversation_mismatch') {
                this.clearConversation();
                this.startConversation();
            } else if (data.code === 'invite_invalid') {
                alert('Ссылка недействительна или срок её действия истёк.');
            }
        } catch (error) {
            console.error('Chat start error:', error);
        }
    },

    async loadMessages() {
        if (!this.conversationId) return;

        this.isLoadingMessages = true;
        try {
            const response = await fetch(this.messagesUrl(this.isOpen));
            
            if (response.status === 404) {
                this.clearConversation();
                return;
            }

            if (!response.ok) {
                console.error('Load messages HTTP error:', response.status);
                return;
            }
            
            const data = await response.json();

            if (data.success) {
                if (data.conversation) {
                    if (data.conversation.status === 'closed') {
                        this.isConversationClosed = true;
                    }
                    if (data.conversation.manager) {
                        this.updateManagerName(data.conversation.manager);
                    }
                    if (data.conversation.visitor_name && data.conversation.visitor_name !== 'Гость') {
                        this.setVisitorName(data.conversation.visitor_name);
                        this.updateVisitorName(data.conversation.visitor_name);
                    }
                }
                
                if (data.messages && data.messages.length > 0) {
                    this.renderMessages(data.messages);
                    const lastMsg = data.messages[data.messages.length - 1];
                    this.saveLastMessageId(lastMsg.id);
                    
                    const visitorMessages = data.messages.filter(m => m.sender_type === 'visitor');
                    const hasValidContact = this.isContactSatisfied(data.conversation);
                    
                    if (!this.isConversationClosed) {
                        if (hasValidContact) {
                            this.setContactInfoSaved();
                            this.unblockInput();
                        } else if (visitorMessages.length >= 1 && !this.hasContactInfo()) {
                            this.showContactForm();
                            this.blockInput();
                        }
                    }
                }
            }
        } catch (error) {
            console.error('Load messages error:', error);
        } finally {
            this.isLoadingMessages = false;
        }
    },

    async sendMessage() {
        if (this.isSending || this.isInputBlocked) return;
        
        const input = document.getElementById('chat-input');
        const message = input.value.trim();

        if (!message && this.pendingFiles.length === 0) return;
        
        if (!this.conversationId) {
            await this.startConversation();
            if (!this.conversationId) return;
        }

        const messagesCount = document.getElementById('chat-messages').querySelectorAll('.chat-widget__message--visitor').length;
        
        if (messagesCount >= 1 && !this.hasContactInfo()) {
            this.showContactForm();
            this.blockInput();
            return;
        }

        this.isSending = true;
        const sendBtn = document.getElementById('chat-send');
        sendBtn.disabled = true;
        input.disabled = true;

        const formData = new FormData();
        formData.append('conversation_id', this.conversationId);
        formData.append('message', message);
        formData.append('product_id', this.getProductId() || '');
        formData.append('product_name', this.getProductName() || '');
        if (this.inviteToken) {
            formData.append('invite_token', this.inviteToken);
        }
        
        this.pendingFiles.forEach(file => {
            formData.append('attachments[]', file);
        });

        input.value = '';
        this.clearPendingFiles();

        document.getElementById('chat-welcome').style.display = 'none';
        
        const tempId = 'temp_' + Date.now();
        const tempMessage = {
            id: tempId,
            sender_type: 'visitor',
            message: message,
            created_at: this.formatMoscowTime(new Date()),
            attachments: []
        };
        
        this.appendMessage(tempMessage);
        this.scrollToBottom();

        try {
            const response = await fetch('/api/chat/message', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formData
            });
            
            if (response.status === 404) {
                this.clearConversation();
                alert('Чат не найден. Пожалуйста, начните новый чат.');
                location.reload();
                return;
            }

            const data = await response.json();
            
            if (data.success && data.message) {
                const container = document.getElementById('chat-messages');
                const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
                if (tempEl) {
                    tempEl.remove();
                }
                
                this.appendMessage(data.message);
                this.saveLastMessageId(data.message.id);
                this.scrollToBottom();
                
                const visitorMessagesCount = document.getElementById('chat-messages').querySelectorAll('.chat-widget__message--visitor').length;
                
                if (visitorMessagesCount >= 1 && !this.hasContactInfo()) {
                    this.showContactForm();
                    this.blockInput();
                }
                
                setTimeout(() => this.checkNewMessages(), 300);
                
                if (data.conversation) {
                    if (data.conversation.manager) {
                        this.updateManagerName(data.conversation.manager);
                    }
                    const hasValidContact = this.isContactSatisfied(data.conversation);
                    if (hasValidContact) {
                        this.setContactInfoSaved();
                        this.unblockInput();
                    }
                }
            } else if (data.closed) {
                this.clearConversation();
                alert('Чат был закрыт. Начните новый чат.');
                location.reload();
            } else {
                const container = document.getElementById('chat-messages');
                const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
                if (tempEl) {
                    tempEl.remove();
                }
            }
        } catch (error) {
            console.error('Send message error:', error);
            const container = document.getElementById('chat-messages');
            const tempEl = container.querySelector(`[data-temp-id="${tempId}"]`);
            if (tempEl) {
                tempEl.remove();
            }
        } finally {
            this.isSending = false;
            if (!this.isInputBlocked) {
                input.disabled = false;
                this.updateSendButton();
            }
        }
    },
    
    blockInput() {
        this.isInputBlocked = true;
        const input = document.getElementById('chat-input');
        const sendBtn = document.getElementById('chat-send');
        input.disabled = true;
        input.value = '';
        sendBtn.disabled = true;
        input.placeholder = this.isInviteMode()
            ? 'Введите имя для продолжения'
            : 'Введите имя и телефон для продолжения';
    },
    
    unblockInput() {
        this.isInputBlocked = false;
        const input = document.getElementById('chat-input');
        input.disabled = false;
        input.placeholder = 'Введите сообщение...';
        document.getElementById('chat-contact-form').style.display = 'none';
        this.updateSendButton();
    },

    appendMessage(msg) {
        const container = document.getElementById('chat-messages');
        const msgId = msg.id?.toString() || '';
        
        if (msgId && !msgId.startsWith('temp_')) {
            const existing = container.querySelector(`[data-message-id="${msgId}"]`);
            if (existing) return;
        }

        // Если пришло сообщение и мы видели "ИИ пишет", убираем индикатор
        const indicator = document.getElementById('manager-typing-indicator');
        if (indicator) indicator.remove();
        if (msg.sender_type === 'manager' && !msgId.startsWith('temp_')) {
            this.setTypingState(false);
        }
        
        const div = document.createElement('div');
        div.className = `chat-widget__message chat-widget__message--${msg.sender_type}`;
        if (msgId) {
            div.setAttribute('data-message-id', msgId);
        }
        if (msgId && msgId.startsWith('temp_')) {
            div.setAttribute('data-temp-id', msgId);
        }
        
        let attachmentsHtml = '';
        if (msg.attachments && msg.attachments.length > 0) {
            attachmentsHtml = '<div class="chat-widget__message-attachments">';
            msg.attachments.forEach(att => {
                if (att.type === 'image') {
                    attachmentsHtml += `<img src="${att.thumbnail_url || att.url}" alt="${att.original_name}" class="chat-widget__msg-img" data-full="${att.url}" title="Нажмите для просмотра">`;
                } else {
                    attachmentsHtml += `<a href="${att.url}" target="_blank" class="chat-widget__file">${att.original_name} (${att.size})</a>`;
                }
            });
            attachmentsHtml += '</div>';
        }

        let messageText = msg.message || '';
        let productsHtml = '';

        // Используем готовый массив рекомендованных товаров из JSON
        if (msg.recommended_products && msg.recommended_products.length > 0) {
            productsHtml = '<div class="chat-product-cards">';
            msg.recommended_products.forEach(p => {
                productsHtml += `
                        <a href="${p.url}" target="_blank" class="chat-product-card">
                            <img src="${p.image || 'https://woodstream.online/images/icons/logo.svg'}" alt="${p.name}" class="chat-product-card__img" onerror="this.src='https://woodstream.online/images/icons/logo.svg'">
                            <div class="chat-product-card__info">
                                <div class="chat-product-card__name">${p.name}</div>
                                <div class="chat-product-card__price">${p.price}</div>
                            </div>
                        </a>
                    `;
                });
            productsHtml += '</div>';
        }

        div.innerHTML = `
            <div class="chat-widget__message-content">
                ${messageText ? `<p>${this.escapeHtml(messageText)}</p>` : ''}
                ${productsHtml}
                ${attachmentsHtml}
            </div>
            <span class="chat-widget__message-time">${this.renderMessageMeta(msg)}</span>
        `;
        
        container.appendChild(div);
        this.scrollToBottom();
    },

    renderMessageMeta(msg) {
        const managerRawName = msg.manager && msg.manager.name ? msg.manager.name : (msg.is_ai ? 'Woodstream ИИ' : 'Менеджер');
        const managerName = msg.sender_type === 'manager' ? this.escapeHtml(managerRawName) + ' • ' : '';
        const createdAt = msg.created_at || '';

        if (msg.sender_type !== 'visitor') {
            return `<span class="chat-widget__message-meta-main">${managerName}${createdAt}</span>`;
        }

        const statusLabel = msg.status_label || (msg.is_read ? 'Прочитано' : 'Доставлено');
        const statusTime = msg.status_time || msg.read_at || createdAt;

        return `
            <span class="chat-widget__message-status">
                <span class="chat-widget__status-dot"></span>
                ${statusLabel}${statusTime ? ` ${statusTime}` : ''}
            </span>
        `;
    },

    handleFiles(files) {
        this.pendingFiles = Array.from(files).slice(0, 5);
        this.updateAttachmentsPreview();
        this.updateSendButton();
    },

    addFiles(files) {
        const existing = this.pendingFiles || [];
        const combined = existing.concat(Array.from(files));
        this.pendingFiles = combined.slice(0, 5);
        this.updateAttachmentsPreview();
        this.updateSendButton();
    },

    updateAttachmentsPreview() {
        const container = document.getElementById('chat-attachments');

        if (this.pendingFiles.length === 0) {
            container.style.display = 'none';
            container.innerHTML = '';
            return;
        }

        container.style.display = 'flex';
        container.innerHTML = '';

        this.pendingFiles.forEach((file, i) => {
            const item = document.createElement('div');
            item.className = 'chat-widget__attachment-preview';

            const removeBtn = `<button type="button" class="chat-widget__attachment-remove" onclick="ChatWidget.removeFile(${i})">&times;</button>`;

            if (file.type.startsWith('image/')) {
                // Кнопка удаления снаружи img-wrap чтобы не обрезалась overflow:hidden
                item.innerHTML = `
                    <div class="chat-widget__attachment-img-wrap" data-preview-idx="${i}">
                        <span class="chat-widget__attachment-loading">...</span>
                    </div>
                    ${removeBtn}
                `;

                const reader = new FileReader();
                reader.onload = (e) => {
                    const wrap = item.querySelector('.chat-widget__attachment-img-wrap');
                    if (wrap) {
                        wrap.innerHTML = `<img src="${e.target.result}" alt="${file.name}" class="chat-widget__attachment-thumb" data-src="${e.target.result}">`;
                    }
                };
                reader.readAsDataURL(file);
            } else {
                const shortName = file.name.length > 18 ? file.name.substring(0, 15) + '...' : file.name;
                item.innerHTML = `
                    <div class="chat-widget__attachment-file-wrap">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
                        <span title="${file.name}">${shortName}</span>
                        ${removeBtn}
                    </div>
                `;
            }

            container.appendChild(item);
        });
    },

    removeFile(index) {
        this.pendingFiles.splice(index, 1);
        this.updateAttachmentsPreview();
        this.updateSendButton();
    },

    clearPendingFiles() {
        this.pendingFiles = [];
        document.getElementById('chat-file').value = '';
        document.getElementById('chat-attachments').style.display = 'none';
        document.getElementById('chat-attachments').innerHTML = '';
        this.updateSendButton();
    },

    showContactForm() {
        document.getElementById('chat-contact-form').style.display = 'block';
    },

    async saveContact() {
        const name = document.getElementById('chat-visitor-name').value.trim();
        const phone = document.getElementById('chat-visitor-phone').value.trim();

        if (this.isInviteMode() && !name) {
            alert('Пожалуйста, введите имя');
            return;
        }

        if (!this.isInviteMode() && (!name || !phone)) {
            alert('Пожалуйста, введите имя и телефон');
            return;
        }

        try {
            const response = await fetch('/api/chat/visitor-info', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: JSON.stringify({
                    conversation_id: this.conversationId,
                    name: name,
                    phone: phone,
                    invite_token: this.inviteToken || undefined,
                })
            });

            const data = await response.json();
            
            if (data.success) {
                if (name) {
                    this.setInviteName(name);
                }
                document.getElementById('chat-contact-form').style.display = 'none';
                this.setContactInfoSaved();
                this.unblockInput();
                
                if (data.conversation && data.conversation.visitor_name) {
                    this.setVisitorName(data.conversation.visitor_name);
                    this.updateVisitorName(data.conversation.visitor_name);
                }
                
                this.loadMessages();
            }
        } catch (error) {
            console.error('Save contact error:', error);
        }
    },
    
    updateVisitorName(name) {
        if (!name || name === 'Гость') return;
        
        const messages = document.querySelectorAll('.chat-widget__message--visitor');
        messages.forEach(msg => {
            const timeEl = msg.querySelector('.chat-widget__message-time');
            if (timeEl) {
                const time = timeEl.textContent.match(/\d{2}:\d{2}/);
                if (time && !timeEl.textContent.includes(name)) {
                    const statusEl = timeEl.querySelector('.chat-widget__message-status');
                    timeEl.innerHTML = `${this.escapeHtml(name)} • ${time[0]}${statusEl ? statusEl.outerHTML : ''}`;
                }
            }
        });
    },
    
    updateManagerName(manager) {
        const statusEl = document.getElementById('chat-status');
        if (this.isTyping) return;

        if (manager && manager.name) {
            statusEl.textContent = manager.name + ' на связи';
        } else {
            statusEl.textContent = 'Мы онлайн';
        }
    },

    isTyping: false,
    isAnyTyping(data) {
        return !!(data && (data.manager_typing || data.is_ai_typing));
    },

    getTypingLabel(data) {
        if (data?.is_ai_typing) {
            return 'Woodstream ИИ пишет...';
        }

        const name = data?.typing_manager?.name || data?.conversation?.manager?.name || 'Менеджер';
        return `${name} пишет...`;
    },

    setTypingState(isTyping, label = 'Менеджер пишет...') {
        if (this.isTyping === isTyping && !isTyping) return;
        this.isTyping = isTyping;

        const statusEl = document.getElementById('chat-status');
        const messagesContainer = document.getElementById('chat-messages');

        if (isTyping) {
            statusEl.innerHTML = `<div class="chat-widget__status--typing"><div class="chat-widget__pulse"></div> ${this.escapeHtml(label)}</div>`;
            
            if (!document.getElementById('manager-typing-indicator')) {
                const indicator = document.createElement('div');
                indicator.id = 'manager-typing-indicator';
                indicator.className = 'chat-typing-indicator';
                indicator.innerHTML = '<span></span><span></span><span></span>';
                messagesContainer.appendChild(indicator);
                this.scrollToBottom();
            }
        } else {
            const indicator = document.getElementById('manager-typing-indicator');
            if (indicator) indicator.remove();
            
            if (this.conversationId) {
                fetch(this.messagesUrl(false))
                    .then(r => r.json())
                    .then(data => {
                        if (data.success && data.conversation && data.conversation.manager) {
                            this.updateManagerName(data.conversation.manager);
                        } else {
                            statusEl.textContent = 'Мы онлайн';
                        }
                    });
            }
        }
    },

    isContactSatisfied(conversation) {
        if (!conversation) return false;

        const hasName = !!(conversation.visitor_name && conversation.visitor_name !== 'Гость');
        if (this.isInviteMode()) {
            return hasName;
        }

        const hasPhone = !!(conversation.visitor_phone && conversation.visitor_phone.trim() !== '');
        return hasName && hasPhone;
    },

    hasContactInfo() {
        const saved = localStorage.getItem(this.storageKey('chat_contact_saved'));
        const savedConversationId = localStorage.getItem(this.storageKey('chat_contact_conversation_id'));
        const currentConversationId = this.conversationId?.toString();
        
        if (saved === '1' && savedConversationId === currentConversationId && currentConversationId) {
            return true;
        }
        
        return false;
    },
    
    setContactInfoSaved() {
        localStorage.setItem(this.storageKey('chat_contact_saved'), '1');
        if (this.conversationId) {
            localStorage.setItem(this.storageKey('chat_contact_conversation_id'), this.conversationId.toString());
            localStorage.setItem(this.storageKey('chat_conversation_id'), this.conversationId.toString());
        }
    },
    
    checkContactRequirement() {
        if (!this.conversationId) return;
        
        if (this.hasContactInfo()) {
            this.unblockInput();
            return;
        }
        
        fetch(this.messagesUrl(this.isOpen))
            .then(res => res.json())
            .then(data => {
                if (data.success && data.conversation) {
                    const hasContact = this.isContactSatisfied(data.conversation);
                    if (hasContact) {
                        this.setContactInfoSaved();
                        this.unblockInput();
                    } else {
                        const visitorMessages = document.getElementById('chat-messages').querySelectorAll('.chat-widget__message--visitor');
                        if (visitorMessages.length >= 1) {
                            this.showContactForm();
                            this.blockInput();
                        }
                    }
                }
            })
            .catch(() => {});
    },

    checkExistingSession() {
        document.getElementById('chat-widget').style.display = 'block';
        if (this.isInviteMode() && !this.isOpen) {
            this.toggle();
        }
        if (!this.conversationId) {
            this.updateCurrentManager();
        }
    },
    
    async updateCurrentManager() {
        try {
            const response = await fetch('/api/chat/current-manager');
            const data = await response.json();
            if (data.success && data.manager) {
                this.updateManagerName(data.manager);
            }
        } catch (e) {
            console.error('Load manager error:', e);
        }
    },

    showClosedNotice() {
        const container = document.getElementById('chat-messages');
        if (container.querySelector('.chat-widget__closed-notice')) return;
        const notice = document.createElement('div');
        notice.className = 'chat-widget__closed-notice';
        notice.innerHTML = `
            <p>Диалог завершён менеджером</p>
            <button type="button" onclick="ChatWidget.startNewChat()">Начать новый чат</button>
        `;
        container.appendChild(notice);
        this.scrollToBottom();
        this.blockInput();
        document.getElementById('chat-contact-form').style.display = 'none';
    },

    startNewChat() {
        this.isConversationClosed = false;
        this.clearConversation();
        const container = document.getElementById('chat-messages');
        container.innerHTML = '';
        document.getElementById('chat-welcome').style.display = 'block';
        document.getElementById('chat-contact-form').style.display = 'none';
        this.unblockInput();
        this.startConversation();
    },

    scrollToBottom() {
        const container = document.getElementById('chat-messages');
        container.scrollTop = container.scrollHeight;
    },

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    },

    getProductId() {
        const meta = document.querySelector('meta[name="product-id"]');
        if (meta && meta.content) return parseInt(meta.content);
        
        const urlMatch = window.location.pathname.match(/\/shop\/(\d+)/);
        if (urlMatch) return parseInt(urlMatch[1]);
        
        return null;
    },

    getProductName() {
        const meta = document.querySelector('meta[name="product-name"]');
        if (meta && meta.content) return meta.content;
        
        const h1 = document.querySelector('h1, .product-name, h4.product-name');
        if (h1) return h1.textContent.trim();
        
        return null;
    },
    
    visitorName: null,
    getVisitorName() {
        return this.visitorName;
    },
    
    setVisitorName(name) {
        this.visitorName = name;
    },
    
    formatMoscowTime(date) {
        return new Intl.DateTimeFormat('ru-RU', {
            timeZone: 'Europe/Moscow',
            hour: '2-digit',
            minute: '2-digit'
        }).format(date);
    }
};

document.addEventListener('DOMContentLoaded', () => ChatWidget.init());

// ── Фикс клавиатуры на мобилке (iOS/Android) ──────────────────────────────
// На iOS visualViewport сжимается при появлении клавиатуры.
// Синхронизируем размер окна чата с реальным видимым viewport'ом.
(function () {
    if (!window.visualViewport) return;

    function onViewportChange() {
        var win = document.getElementById('chat-window');
        if (!win) return;
        if (window.innerWidth > 768) return; // только мобилка
        if (win.style.display === 'none') return; // чат закрыт

        var vv = window.visualViewport;
        win.style.setProperty('top', vv.offsetTop + 'px', 'important');
        win.style.setProperty('height', vv.height + 'px', 'important');
    }

    window.visualViewport.addEventListener('resize', onViewportChange);
    window.visualViewport.addEventListener('scroll', onViewportChange);

    // Вызываем сразу при открытии чата
    var origToggle = window.ChatWidget && window.ChatWidget.toggle;
    document.addEventListener('DOMContentLoaded', function () {
        var originalToggle = window.ChatWidget.toggle.bind(window.ChatWidget);
        window.ChatWidget.toggle = function () {
            originalToggle();
            setTimeout(onViewportChange, 50);
        };
    });
})();
</script>
