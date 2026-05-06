<x-filament-panels::page>
    <div class="theme-settings-container">
        <div class="theme-grid">
            <div class="theme-card" data-theme="1c" onclick="setAdminTheme('1c')">
                <div class="theme-preview theme-preview-1c">
                    <div class="preview-sidebar"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">1С</div>
                    <div class="theme-desc">Классический офисный стиль</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>

            <div class="theme-card" data-theme="gray" onclick="setAdminTheme('gray')">
                <div class="theme-preview theme-preview-gray">
                    <div class="preview-sidebar"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">Серая спокойная</div>
                    <div class="theme-desc">Нейтральные тона</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>

            <div class="theme-card" data-theme="office" onclick="setAdminTheme('office')">
                <div class="theme-preview theme-preview-office">
                    <div class="preview-sidebar"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">Холодный офис</div>
                    <div class="theme-desc">Холодные синие оттенки</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>

            <div class="theme-card" data-theme="bw" onclick="setAdminTheme('bw')">
                <div class="theme-preview theme-preview-bw">
                    <div class="preview-sidebar"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">Чёрно-белая</div>
                    <div class="theme-desc">Максимально нейтральная</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>

            <div class="theme-card" data-theme="old" onclick="setAdminTheme('old')">
                <div class="theme-preview theme-preview-old">
                    <div class="preview-sidebar"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">Как старая админка</div>
                    <div class="theme-desc">Привычный интерфейс</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>

            <div class="theme-card" data-theme="" onclick="setAdminTheme('')">
                <div class="theme-preview theme-preview-default">
                    <div class="preview-sidebar" style="background: #fbbf24;"></div>
                    <div class="preview-content">
                        <div class="preview-header"></div>
                        <div class="preview-table">
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                            <div class="preview-row"></div>
                        </div>
                        <div class="preview-btn" style="background: #fbbf24;"></div>
                    </div>
                </div>
                <div class="theme-info">
                    <div class="theme-name">Стандартная</div>
                    <div class="theme-desc">Тема Filament по умолчанию</div>
                </div>
                <div class="theme-check">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                    </svg>
                </div>
            </div>
        </div>

        <div class="theme-note">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="note-icon">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            <span>Настройки сохраняются в браузере и применяются автоматически</span>
        </div>
    </div>

    <style>
        .theme-settings-container {
            max-width: 1200px;
        }

        .theme-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .theme-card {
            position: relative;
            background: #fff;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .dark .theme-card {
            background: #1f2937;
            border-color: #374151;
        }

        .theme-card:hover {
            border-color: #9ca3af;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }

        .dark .theme-card:hover {
            border-color: #6b7280;
        }

        .theme-card.active {
            border-color: #4A90E2;
            box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.2);
        }

        .theme-preview {
            display: flex;
            height: 120px;
            border-radius: 8px;
            overflow: hidden;
            margin-bottom: 1rem;
            border: 1px solid #e5e7eb;
        }

        .dark .theme-preview {
            border-color: #374151;
        }

        .preview-sidebar {
            width: 40px;
            flex-shrink: 0;
        }

        .preview-content {
            flex: 1;
            padding: 8px;
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .preview-header {
            height: 16px;
            border-radius: 3px;
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
        }

        .preview-table {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .preview-row {
            height: 14px;
            background: #fff;
            border-radius: 2px;
            border-bottom: 1px solid #e5e7eb;
        }

        .preview-btn {
            width: 50px;
            height: 16px;
            border-radius: 3px;
            align-self: flex-end;
        }

        .theme-preview-1c {
            background: #F2F2F2;
        }
        .theme-preview-1c .preview-sidebar {
            background: #3A3A3A;
        }
        .theme-preview-1c .preview-btn {
            background: #5B9BD5;
        }

        .theme-preview-gray {
            background: #FAFAFA;
        }
        .theme-preview-gray .preview-sidebar {
            background: #4B4F54;
        }
        .theme-preview-gray .preview-btn {
            background: #6C8EBF;
        }

        .theme-preview-office {
            background: #F4F6F8;
        }
        .theme-preview-office .preview-sidebar {
            background: #2F3B46;
        }
        .theme-preview-office .preview-btn {
            background: #4F81BD;
        }

        .theme-preview-bw {
            background: #FFFFFF;
        }
        .theme-preview-bw .preview-sidebar {
            background: #3C3C3C;
        }
        .theme-preview-bw .preview-btn {
            background: #7A7A7A;
        }

        .theme-preview-old {
            background: #F5F7FA;
        }
        .theme-preview-old .preview-sidebar {
            background: #2F3A45;
        }
        .theme-preview-old .preview-btn {
            background: #4A90E2;
        }

        .theme-preview-default {
            background: #fef3c7;
        }

        .theme-info {
            text-align: center;
        }

        .theme-name {
            font-size: 1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 0.25rem;
        }

        .dark .theme-name {
            color: #f3f4f6;
        }

        .theme-desc {
            font-size: 0.875rem;
            color: #6b7280;
        }

        .dark .theme-desc {
            color: #9ca3af;
        }

        .theme-check {
            position: absolute;
            top: 0.75rem;
            right: 0.75rem;
            width: 24px;
            height: 24px;
            background: #4A90E2;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
        }

        .theme-check svg {
            width: 14px;
            height: 14px;
            color: #fff;
        }

        .theme-card.active .theme-check {
            display: flex;
        }

        .theme-note {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
            padding: 1rem;
            background: #f3f4f6;
            border-radius: 8px;
            color: #6b7280;
            font-size: 0.875rem;
        }

        .dark .theme-note {
            background: #374151;
            color: #9ca3af;
        }

        .note-icon {
            width: 20px;
            height: 20px;
            flex-shrink: 0;
        }
    </style>

    <script>
        function setAdminTheme(theme) {
            if (theme) {
                localStorage.setItem('adminTheme', theme);
                document.body.setAttribute('data-admin-theme', theme);
                document.documentElement.setAttribute('data-admin-theme', theme);
            } else {
                localStorage.removeItem('adminTheme');
                document.body.removeAttribute('data-admin-theme');
                document.documentElement.removeAttribute('data-admin-theme');
            }
            updateThemeCards();
        }

        function updateThemeCards() {
            const currentTheme = localStorage.getItem('adminTheme') || '';
            document.querySelectorAll('.theme-card').forEach(card => {
                const cardTheme = card.getAttribute('data-theme');
                if (cardTheme === currentTheme) {
                    card.classList.add('active');
                } else {
                    card.classList.remove('active');
                }
            });
        }

        (function() {
            const savedTheme = localStorage.getItem('adminTheme');
            if (savedTheme) {
                document.body.setAttribute('data-admin-theme', savedTheme);
            }
            updateThemeCards();
        })();
        
        document.addEventListener('DOMContentLoaded', updateThemeCards);
    </script>
</x-filament-panels::page>

