@php
    $record = $getRecord();
    $avatarUrl = $record ? $record->avatar : null;
    
    if ($avatarUrl) {
        $avatarUrl = str_replace('\\', '/', $avatarUrl);

        if (!str_starts_with($avatarUrl, 'http')) {
            if (!str_starts_with($avatarUrl, '/')) {
                $avatarUrl = '/' . $avatarUrl;
            }

            $avatarUrl = preg_replace('#/+#', '/', $avatarUrl);

            $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
            $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

            $cleanPath = ltrim($avatarUrl, '/');
            $base = \Illuminate\Support\Facades\File::exists(public_path($cleanPath))
                ? $primaryBase
                : $fallbackBase;
            $avatarUrl = $base . '/' . $cleanPath;
        }
    }
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css">
<style>[x-cloak] { display: none !important; }</style>

<div 
    x-data="avatarPreview()"
    x-init="init()"
    x-show="isReady && currentUrl && !isDeleted"
    x-cloak
    class="avatar-preview-wrapper rounded-lg border border-gray-300 dark:border-gray-700 p-4 bg-white dark:bg-gray-800 relative"
    style="z-index: 1; pointer-events: auto; isolation: isolate;"
>
    <a 
        :href="currentUrl" 
        class="block relative group cursor-zoom-in"
        @click.prevent.stop="openLightbox()"
    >
        <img 
            :src="currentUrl" 
            alt="Главное изображение" 
            class="rounded-lg shadow-md"
            style="width: 266px; height: 370px; object-fit: contain;"
            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'200\' height=\'200\'%3E%3Crect fill=\'%23ddd\' width=\'200\' height=\'200\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\'%3EОшибка загрузки%3C/text%3E%3C/svg%3E'"
        >
            <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-30 transition-all duration-200 flex items-center justify-center rounded-lg">
                <svg class="w-12 h-12 text-white opacity-0 group-hover:opacity-100 transition-opacity duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path>
                </svg>
            </div>
        </a>
        <div class="absolute top-6 right-6 flex gap-2 z-10">
            @if($record && $record->original_avatar)
                <a 
                    href="{{ route('product.download.original.avatar', ['id' => $record->id]) }}"
                    class="admin-theme-btn rounded-lg px-4 py-2 shadow-lg transition-all duration-200 flex items-center gap-2 hover:brightness-90"
                    style="white-space: nowrap; font-size: 13px; font-weight: 600; text-decoration: none; color: #fff !important;"
                    title="Скачать оригинал без водяного знака"
                >
                    <svg class="w-5 h-5" style="flex-shrink: 0;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                    </svg>
                    <span style="color: #fff !important;">Скачать оригинал</span>
                </a>
            @endif
            <button 
                type="button"
                onclick="deleteAvatar()"
                class="admin-theme-btn rounded-lg px-4 py-2 shadow-lg transition-all duration-200 flex items-center gap-2 hover:brightness-90"
                title="Удалить главное изображение"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Удалить
            </button>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>

    <script>
        function avatarPreview() {
            return {
                currentUrl: '',
                rawUrl: '{{ $avatarUrl ?? "" }}',
                lastPath: '',
                isDeleted: false,
                isReady: false,

                init() {
                    if (window.avatarPreviewInitialized) {
                        return;
                    }
                    window.avatarPreviewInitialized = true;
                    
                    const deletedFlag = localStorage.getItem('avatar_deleted_{{ $record ? $record->id : "new" }}');
                    
                    if (!this.rawUrl || this.rawUrl === '') {
                        localStorage.removeItem('avatar_deleted_{{ $record ? $record->id : "new" }}');
                        this.isDeleted = true;
                        this.isReady = true;
                        return;
                    }
                    
                    if (deletedFlag === 'true') {
                        this.isDeleted = true;
                        this.currentUrl = '';
                        this.isReady = true;
                        return;
                    }
                    
                    // Доверяем PHP-сгенерированному URL, не проверяем через Image()
                    this.currentUrl = this.rawUrl;
                    this.updateLastPath();
                    this.isReady = true;
                },
                
                checkImageExists(url) {
                    return new Promise((resolve) => {
                        const img = new Image();
                        img.onload = () => resolve(true);
                        img.onerror = () => resolve(false);
                        img.src = url;
                    });
                },

                openLightbox() {
                    if (typeof Fancybox !== 'undefined' && this.currentUrl) {
                        Fancybox.show([{
                            src: this.currentUrl,
                            caption: 'Главное изображение'
                        }], {
                            Toolbar: {
                                display: {
                                    left: ["infobar"],
                                    middle: [],
                                    right: ["close"]
                                }
                            }
                        });
                    }
                    return false;
                },

                extractPath(url) {
                    if (!url) return '';
                    return url.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/');
                },

                updateLastPath() {
                    this.lastPath = this.extractPath(this.currentUrl);
                }
            };
        }

        async function deleteAvatar() {
            if (!confirm('Вы уверены, что хотите удалить главное изображение?\n\nИзображение будет удалено после сохранения формы.')) {
                return;
            }

            // 🔥 ОТЛОЖЕННОЕ УДАЛЕНИЕ: НЕ делаем DELETE запрос сразу
            // Только помечаем для удаления и скрываем визуально
            
            localStorage.setItem('avatar_deleted_{{ $record ? $record->id : "new" }}', 'true');

            const previewElement = document.querySelector('[x-data*="avatarPreview"]');
            
            if (previewElement) {
                if (previewElement.__x && previewElement.__x.$data) {
                    previewElement.__x.$data.isDeleted = true;
                    previewElement.__x.$data.currentUrl = '';
                } else if (typeof Alpine !== 'undefined') {
                    const component = Alpine.$data(previewElement);
                    if (component) {
                        component.isDeleted = true;
                        component.currentUrl = '';
                    }
                }
                
                previewElement.style.display = 'none';
            }

            const formElement = document.querySelector('form');
            if (formElement) {
                const wireId = formElement.getAttribute('wire:id');
                if (wireId && window.Livewire) {
                    const livewireComponent = window.Livewire.find(wireId);
                    if (livewireComponent) {
                        livewireComponent.set('data.avatar', '');
                        livewireComponent.set('data.delete_avatar', '1');
                    }
                }
                
                // Помечаем форму как "dirty"
                formElement.setAttribute('data-dirty', 'true');
            }
            
            const avatarInput = document.querySelector('input[wire\\:model="data.avatar"]');
            if (avatarInput) {
                avatarInput.value = '';
                avatarInput.dispatchEvent(new Event('input', { bubbles: true }));
            }
            
            const deleteInput = document.querySelector('input[wire\\:model="data.delete_avatar"]');
            if (deleteInput) {
                deleteInput.value = '1';
                deleteInput.dispatchEvent(new Event('input', { bubbles: true }));
            }

            // Показываем уведомление
            const notification = document.createElement('div');
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #f59e0b;
                color: white;
                padding: 16px 24px;
                border-radius: 8px;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                z-index: 99999;
                font-weight: 600;
                font-size: 14px;
                animation: slideInRight 0.3s ease-out;
            `;
            notification.innerHTML = '⏳ Главное изображение будет удалено при сохранении';
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.style.animation = 'slideOutRight 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
            
            console.log('✅ Главное изображение помечено для удаления (будет удалено при сохранении)');
        }
    </script>

