@php
    $record = $getRecord();
    $images = [];
    $originalImages = [];
    
    if ($record) {
        $imagesData = $record->images;
        $rawImages = [];
        
        if ($imagesData) {
            if (is_array($imagesData)) {
                $rawImages = $imagesData;
            } elseif (is_string($imagesData)) {
                $decoded = json_decode($imagesData, true);
                if (is_array($decoded)) {
                    $rawImages = $decoded;
                }
            }
        }
        
        $originalImagesData = $record->original_images;
        $rawOriginalImages = [];
        if ($originalImagesData) {
            if (is_array($originalImagesData)) {
                $rawOriginalImages = $originalImagesData;
            } elseif (is_string($originalImagesData)) {
                $decoded = json_decode($originalImagesData, true);
                if (is_array($decoded)) {
                    $rawOriginalImages = $decoded;
                }
            }
        }

        // Если original_images не заполнены в БД — вычисляем пути сами
        // (та же логика что в DownloadOriginalImageController::collectOriginalPaths)
        if (empty($rawOriginalImages) && !empty($rawImages)) {
            $base     = 'images/uploads/';
            $origBase = 'images/uploads/originals/';
            foreach ($rawImages as $img) {
                if (empty($img)) {
                    $rawOriginalImages[] = null;
                    continue;
                }
                $img = str_replace('\\', '/', ltrim($img, '/'));
                $derived = str_contains($img, $base)
                    ? str_replace($base, $origBase, $img)
                    : $origBase . basename($img);
                // Проверяем что файл физически существует
                $rawOriginalImages[] = \Illuminate\Support\Facades\File::exists(public_path($derived))
                    ? $derived
                    : null;
            }
        }

        $primaryBase = rtrim(config('app.uploads_base_url', config('app.url')), '/');
        $fallbackBase = rtrim(config('app.uploads_fallback_base_url', 'https://woodstream.online'), '/');

        foreach ($rawImages as $index => $img) {
            if (empty($img)) {
                continue;
            }
            
            $img = str_replace('\\', '/', $img);

            if (str_starts_with($img, 'http')) {
                $images[] = $img;
                $originalImages[] = $rawOriginalImages[$index] ?? null;
                continue;
            }

            if (!str_starts_with($img, '/')) {
                $img = '/' . $img;
            }

            $img = preg_replace('#/+#', '/', $img);
            $cleanPath = ltrim($img, '/');

            $localExists = \Illuminate\Support\Facades\File::exists(public_path($cleanPath));
            
            if ($localExists) {
                $images[] = $primaryBase . '/' . $cleanPath;
                $originalImages[] = $rawOriginalImages[$index] ?? null;
            } else {
                $images[] = $fallbackBase . '/' . $cleanPath;
                $originalImages[] = $rawOriginalImages[$index] ?? null;
            }
        }
    }
@endphp

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.css">

<div 
    class="gallery-manager-wrapper"
    x-data="galleryManager{{ $getRecord()->id }}()"
    x-init="init()"
    x-cloak
    style="position: relative; z-index: 1; isolation: isolate;"
    x-show="isReady"
>
        <div class="gallery-header" @click.stop>
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <h3 x-text="'Галерея изображений (' + galleryImages.length + ')'">Галерея изображений ({{ count($images) }})</h3>
                <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; user-select: none;" @click.stop>
                    <input 
                        type="checkbox" 
                        x-model="dragDropEnabled"
                        style="width: 18px; height: 18px; cursor: pointer;"
                        @click.stop
                    >
                    <span style="font-size: 14px; font-weight: 600; color: #475769;">Drag&Drop</span>
                </label>
            </div>
        </div>
        <div class="gallery-grid" id="gallery-grid-{{ $getRecord()->id }}">
            <template x-for="(imageUrl, index) in galleryImages" :key="imageUrl">
                <div 
                    class="gallery-item" 
                    :class="{ 
                        'gallery-item-dragging': draggedIndex === index, 
                        'gallery-item-dragover': dragOverIndex === index,
                        'gallery-item-draggable': dragDropEnabled 
                    }"
                    :data-image-url="imageUrl"
                    :draggable="dragDropEnabled"
                    @dragstart="dragDropEnabled ? onDragStart(index, $event) : null"
                    @dragend="dragDropEnabled ? onDragEnd($event) : null"
                    @dragover="dragDropEnabled ? onDragOver(index, $event) : null"
                    @dragleave="dragDropEnabled ? onDragLeave(index, $event) : null"
                    @drop="dragDropEnabled ? onDrop(index, $event) : null"
                >
                    <a 
                        :href="imageUrl" 
                        class="block gallery-image-link"
                        @click.prevent.stop="openGalleryLightbox(index)"
                        style="cursor: zoom-in;"
                    >
                        <img 
                            :src="imageUrl" 
                            :alt="'Изображение ' + (index + 1)"
                            class="gallery-image"
                            style="pointer-events: none;"
                            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\'%3E%3Crect fill=\'%23ddd\' width=\'100\' height=\'100\'/%3E%3Ctext fill=\'%23999\' x=\'50%25\' y=\'50%25\' text-anchor=\'middle\' dy=\'.3em\' font-size=\'12\'%3EОшибка%3C/text%3E%3C/svg%3E'"
                        >
                    </a>
                    <div class="gallery-number" @click.stop>
                        <span x-text="'#' + (index + 1)"></span>
                        <svg x-show="dragDropEnabled" class="gallery-drag-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"></path>
                        </svg>
                    </div>
                    <div class="gallery-actions-bar" @click.stop>
                        <div class="gallery-actions-left">
                            <template x-if="originalImages[index]">
                                <a 
                                    :href="'/admin/old-products/{{ $getRecord()->id }}/download-original-by-path?path=' + encodeURIComponent(originalImages[index])"
                                    class="gallery-icon-btn gallery-icon-btn-download"
                                    @click.stop
                                    title="Скачать оригинал"
                                >
                                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                    </svg>
                                </a>
                            </template>
                            <button 
                                type="button"
                                @click.stop="setAsMainImage(imageUrl)"
                                class="gallery-icon-btn gallery-icon-btn-main"
                                title="Сделать главным"
                            >
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                </svg>
                            </button>
                        </div>
                        <button 
                            type="button"
                            @click.stop="deleteGalleryImage(imageUrl)"
                            class="gallery-icon-btn gallery-icon-btn-delete"
                            title="Удалить"
                        >
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </template>
            <div x-show="galleryImages.length === 0" style="padding: 40px; text-align: center; color: #94a3b8;">
                <p>Нет изображений в галерее</p>
            </div>
        </div>
        
        <div class="gallery-actions" x-show="galleryImages.length > 0" @click.stop>
            <button 
                type="button"
                @click.stop="downloadAllOriginals()"
                class="gallery-action-btn gallery-action-download"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Скачать все
            </button>
            <button 
                type="button"
                @click.stop
                onclick="deleteAllGalleryImages{{ $getRecord()->id }}()"
                class="gallery-action-btn gallery-action-delete"
            >
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                </svg>
                Удалить все фотографии
            </button>
        </div>
        
        <p class="gallery-footer" x-show="galleryImages.length > 0" x-text="'Всего изображений: ' + galleryImages.length">
            Всего изображений: {{ count($images) }}
        </p>
    </div>

    <style>
    [x-cloak] {
        display: none !important;
    }
    
    .gallery-manager-wrapper {
        background: #fff;
        border: 2px solid #d1d5db;
        border-radius: 6px;
        padding: 12px;
    }

    body.dark .gallery-manager-wrapper,
    body[data-panel-id="admin"].dark .gallery-manager-wrapper {
        background: #1f2937;
        border-color: #4D5965;
    }

    .gallery-header {
        margin-bottom: 10px;
        padding-bottom: 8px;
        border-bottom: 1px solid #e5e7eb;
    }

    body.dark .gallery-header,
    body[data-panel-id="admin"].dark .gallery-header {
        border-bottom-color: #4D5965;
    }

    .gallery-header h3 {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }

    body.dark .gallery-header h3,
    body[data-panel-id="admin"].dark .gallery-header h3 {
        color: #f3f4f6;
    }

    .gallery-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
    }

    .gallery-item {
        position: relative;
        aspect-ratio: 1/1;
        border-radius: 4px;
        overflow: hidden;
        transition: all 0.15s ease;
        background: #fff;
        border: 1px solid #d1d5db;
    }
    
    .gallery-item-draggable {
        cursor: grab;
    }
    
    .gallery-item-draggable:active {
        cursor: grabbing;
    }

    body.dark .gallery-item,
    body[data-panel-id="admin"].dark .gallery-item {
        background: #1f2937;
        border-color: #4D5965;
    }

    .gallery-item:hover {
        border-color: #fbbf24;
    }

    .gallery-item-dragging {
        opacity: 0.4;
    }

    .gallery-item-dragover {
        border-color: #fbbf24 !important;
        transform: scale(1.05);
    }

    .gallery-item > a {
        display: block;
        width: 100%;
        height: 100%;
        cursor: zoom-in;
    }

    .gallery-image {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }

    .gallery-number {
        position: absolute;
        top: 6px;
        left: 6px;
        background: rgba(0,0,0,0.75);
        padding: 2px 7px;
        border-radius: 4px;
        z-index: 2;
        color: #fbbf24;
        font-weight: 700;
        font-size: 13px;
        display: flex;
        align-items: center;
        gap: 3px;
        user-select: none;
        pointer-events: none;
    }

    .gallery-drag-icon {
        width: 8px;
        height: 8px;
        color: #fbbf24;
        opacity: 0.7;
    }

    .gallery-overlay {
        display: none;
    }

    .gallery-actions-bar {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 6px 8px;
        background: linear-gradient(to top, rgba(0,0,0,0.65) 0%, rgba(0,0,0,0) 100%);
        z-index: 4;
    }

    .gallery-actions-left {
        display: flex;
        gap: 6px;
    }

    .gallery-icon-btn {
        width: 34px;
        height: 34px;
        padding: 0;
        border-radius: 50%;
        border: 2px solid rgba(0,0,0,0.15);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
        box-shadow: 0 2px 6px rgba(0,0,0,0.2);
        text-decoration: none;
        flex-shrink: 0;
        background: rgba(255,255,255,0.92);
        color: #111;
    }

    .gallery-icon-btn svg {
        width: 18px;
        height: 18px;
        stroke: #111;
    }

    .gallery-icon-btn:hover {
        background: #fff;
        transform: scale(1.1);
        box-shadow: 0 3px 10px rgba(0,0,0,0.3);
    }

    .gallery-icon-btn-download {}
    .gallery-icon-btn-main {}
    .gallery-icon-btn-delete {
        border-color: rgba(0,0,0,0.25);
    }

    .gallery-actions {
        display: flex;
        gap: 8px;
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid #e5e7eb;
    }

    body.dark .gallery-actions,
    body[data-panel-id="admin"].dark .gallery-actions {
        border-top-color: #4D5965;
    }

    .gallery-action-btn {
        flex: 1;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 8px 12px;
        border: 1px solid #000;
        border-radius: 6px;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    body.dark .gallery-action-btn,
    body[data-panel-id="admin"].dark .gallery-action-btn {
        border-color: #4D5965;
    }

    .gallery-action-btn svg {
        width: 16px;
        height: 16px;
    }

    .gallery-action-download {
        background: #3b82f6;
        color: #fff;
    }

    .gallery-action-download:hover {
        background: #2563eb;
    }

    .gallery-action-delete {
        background: #ef4444;
        color: #fff;
    }

    .gallery-action-delete:hover {
        background: #dc2626;
    }

    .gallery-footer {
        margin-top: 8px;
        font-size: 11px;
        color: #6b7280;
        text-align: center;
    }

    body.dark .gallery-footer,
    body[data-panel-id="admin"].dark .gallery-footer {
        color: #9ca3af;
    }

    @keyframes slideInRight {
        from { transform: translateX(400px); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }

    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(400px); opacity: 0; }
    }
    </style>

    <script src="https://cdn.jsdelivr.net/npm/@fancyapps/ui@5.0/dist/fancybox/fancybox.umd.js"></script>
    <script>
        // Fancybox инициализируется в Alpine.js компоненте galleryManager{{ $getRecord()->id }}().init()
        
        // Защита от случайного закрытия формы с несохраненными изменениями
        window.addEventListener('beforeunload', function(e) {
            const formElement = document.querySelector('form');
            if (formElement && formElement.getAttribute('data-dirty') === 'true') {
                e.preventDefault();
                e.returnValue = '';
                return 'У вас есть несохраненные изменения в галерее. Вы уверены, что хотите покинуть страницу?';
            }
        });
        
        // Убираем флаг при сохранении формы
        document.addEventListener('DOMContentLoaded', function() {
            const formElement = document.querySelector('form');
            if (formElement) {
                formElement.addEventListener('submit', function() {
                    formElement.removeAttribute('data-dirty');
                });
            }
        });
        
        window.setAsMainImage{{ $getRecord()->id }} = async function(imageUrl) {
            console.log('=== 🔄 УСТАНОВКА ГЛАВНОГО ФОТО (AUTO-SAVE) ===');
            console.log('Новое главное:', imageUrl);

            const normalizedNewMain = imageUrl
                .replace(/https?:\/\/[^\/]+/g, '')
                .replace(/\/\//g, '/');
            
            console.log('Нормализованное новое главное:', normalizedNewMain);

            try {
                // 🔥 ОТПРАВЛЯЕМ AJAX ЗАПРОС НА СЕРВЕР ДЛЯ АВТОМАТИЧЕСКОГО СОХРАНЕНИЯ
                const productId = {{ $getRecord()->id }};
                const csrfToken = document.querySelector('meta[name="csrf-token"]');
                
                console.log('📡 Отправка запроса на сервер...');
                
                const response = await fetch(`/admin/products/${productId}/set-main-image`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken.content,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ url: imageUrl })
                });

                if (!response.ok) {
                    throw new Error(`Server returned ${response.status}`);
                }

                const result = await response.json();
                
                if (!result.success) {
                    throw new Error(result.error || 'Unknown error');
                }

                console.log('✅ Сервер успешно обновил главное изображение', result);

                // 🔥 ОБНОВЛЯЕМ LIVEWIRE КОМПОНЕНТ
                const formElement = document.querySelector('form');
                let livewireComponent = null;
                
                if (formElement) {
                    const wireId = formElement.getAttribute('wire:id');
                    if (wireId && window.Livewire) {
                        livewireComponent = window.Livewire.find(wireId);
                    }
                }
                
                if (!livewireComponent) {
                    const allWireElements = document.querySelectorAll('[wire\\:id]');
                    for (const el of allWireElements) {
                        const wireId = el.getAttribute('wire:id');
                        const comp = window.Livewire.find(wireId);
                        if (comp && comp.get && comp.get('data')) {
                            livewireComponent = comp;
                            break;
                        }
                    }
                }

                if (livewireComponent) {
                    livewireComponent.set('data.avatar', result.avatar);
                    livewireComponent.set('data.original_avatar', result.original_avatar);
                    livewireComponent.set('data.images', JSON.stringify(result.images));
                    livewireComponent.set('data.original_images', JSON.stringify(result.original_images));
                    console.log('✅ Livewire обновлен');
                }

                // 🔥 ОБНОВЛЯЕМ ALPINE.JS КОМПОНЕНТ ГАЛЕРЕИ
                const galleryElement = document.querySelector('[x-data*="galleryManager{{ $getRecord()->id }}"]');
                const galleryComponent = galleryElement ? Alpine.$data(galleryElement) : null;
                
                if (galleryComponent) {
                    galleryComponent.galleryImages = result.images_urls || [];
                    galleryComponent.originalImages = result.original_images || [];
                    console.log('✅ Галерея визуально обновлена');
                }

                // 🔥🔥🔥 ОБНОВЛЯЕМ ПРЕВЬЮ ГЛАВНОГО ИЗОБРАЖЕНИЯ АВТОМАТИЧЕСКИ
                const avatarPreviewElement = document.querySelector('[x-data*="avatarPreview"]');
                if (avatarPreviewElement) {
                    const avatarComponent = Alpine.$data(avatarPreviewElement);
                    if (avatarComponent) {
                        avatarComponent.currentUrl = result.avatar_url;
                        avatarComponent.isDeleted = false;
                        avatarComponent.updateLastPath();
                        
                        // Показываем блок если он был скрыт
                        avatarPreviewElement.style.display = '';
                        
                        console.log('✅ Превью главного изображения обновлено:', result.avatar_url);
                    }
                }

                // Показываем уведомление об успехе (простое и ненавязчивое)
                const notification = document.createElement('div');
                notification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #10b981;
                    color: white;
                    padding: 16px 24px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                    z-index: 99999;
                    font-weight: 600;
                    font-size: 14px;
                    animation: slideInRight 0.3s ease-out;
                `;
                notification.innerHTML = '✅ Главное изображение установлено';
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => notification.remove(), 300);
                }, 2000);

                console.log('✅✅✅ ГЛАВНОЕ ИЗОБРАЖЕНИЕ УСТАНОВЛЕНО И СОХРАНЕНО ✅✅✅');

            } catch (error) {
                console.error('❌ Ошибка установки главного изображения:', error);
                
                const errorNotification = document.createElement('div');
                errorNotification.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: #ef4444;
                    color: white;
                    padding: 16px 24px;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                    z-index: 99999;
                    font-weight: 600;
                    font-size: 14px;
                `;
                errorNotification.innerHTML = '❌ Ошибка: ' + error.message;
                document.body.appendChild(errorNotification);
                
                setTimeout(() => errorNotification.remove(), 4000);
            }
        };

        window.deleteGalleryImage{{ $getRecord()->id }} = async function(imageUrl) {
            if (!confirm('Удалить это изображение?\n\nИзображение будет удалено после сохранения формы.')) {
                return;
            }

            const normalizedUrl = imageUrl
                .replace(/https?:\/\/[^\/]+/g, '')
                .replace(/\/\//g, '/');
            
            const galleryElement = document.querySelector('[x-data*="galleryManager{{ $getRecord()->id }}"]');
            const galleryComponent = galleryElement ? Alpine.$data(galleryElement) : null;
            
            if (!galleryComponent) {
                console.error('❌ Компонент галереи не найден');
                return;
            }

            const indexToRemove = galleryComponent.galleryImages.findIndex(img => {
                const normalized = img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/');
                return normalized === normalizedUrl;
            });
            
            if (indexToRemove === -1) {
                console.error('❌ Изображение не найдено в массиве');
                return;
            }

            // 🔥 ОТЛОЖЕННОЕ УДАЛЕНИЕ: Добавляем в images_to_delete вместо сразу удаления
            try {
                // Получаем текущий список изображений для удаления
                const formElement = document.querySelector('form');
                let livewireComponent = null;
                
                if (formElement) {
                    const wireId = formElement.getAttribute('wire:id');
                    if (wireId && window.Livewire) {
                        livewireComponent = window.Livewire.find(wireId);
                    }
                }
                
                // Получаем текущий список для удаления
                let imagesToDelete = [];
                const imagesToDeleteInput = document.querySelector('textarea[wire\\:model="data.images_to_delete"]');
                if (imagesToDeleteInput && imagesToDeleteInput.value) {
                    try {
                        imagesToDelete = JSON.parse(imagesToDeleteInput.value) || [];
                    } catch (e) {
                        imagesToDelete = [];
                    }
                }
                
                // Добавляем URL в список для удаления
                if (!imagesToDelete.includes(normalizedUrl)) {
                    imagesToDelete.push(normalizedUrl);
                }
                
                // Обновляем Livewire состояние
                if (livewireComponent) {
                    livewireComponent.set('data.images_to_delete', JSON.stringify(imagesToDelete));
                }
                
                // Также обновляем textarea напрямую
                if (imagesToDeleteInput) {
                    imagesToDeleteInput.value = JSON.stringify(imagesToDelete);
                    imagesToDeleteInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                
                // Визуально удаляем из галереи (но фактическое удаление при сохранении)
                galleryComponent.galleryImages.splice(indexToRemove, 1);
                galleryComponent.originalImages.splice(indexToRemove, 1);
                
                // Обновляем Livewire состояние images
                galleryComponent.updateLivewireState();
                
                console.log('✅ Изображение помечено для удаления:', normalizedUrl);
                console.log('📋 Список для удаления:', imagesToDelete);
                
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
                notification.innerHTML = '⏳ Изображение будет удалено при сохранении';
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
                
                // Помечаем форму как "dirty"
                if (formElement) {
                    formElement.setAttribute('data-dirty', 'true');
                }
                
            } catch (error) {
                console.error('❌ Ошибка пометки для удаления:', error);
            }
        };

        window.downloadAllOriginals{{ $getRecord()->id }} = function() {
            window.location.href = '/admin/old-products/download-originals-zip?ids={{ $getRecord()->id }}';
        };

        window.deleteAllGalleryImages{{ $getRecord()->id }} = async function() {
            const galleryElement = document.querySelector('[x-data*="galleryManager{{ $getRecord()->id }}"]');
            const galleryComponent = galleryElement ? Alpine.$data(galleryElement) : null;
            
            if (!galleryComponent || galleryComponent.galleryImages.length === 0) {
                console.warn('Нет изображений для удаления');
                return;
            }

            const totalImages = galleryComponent.galleryImages.length;

            if (!confirm(`Вы уверены, что хотите удалить ВСЕ фотографии из галереи (${totalImages} шт.)?\n\nИзображения будут удалены после сохранения формы.`)) {
                return;
            }

            // 🔥 ОТЛОЖЕННОЕ УДАЛЕНИЕ: Помечаем все изображения для удаления
            try {
                const formElement = document.querySelector('form');
                let livewireComponent = null;
                
                if (formElement) {
                    const wireId = formElement.getAttribute('wire:id');
                    if (wireId && window.Livewire) {
                        livewireComponent = window.Livewire.find(wireId);
                    }
                }
                
                // Нормализуем все URL и добавляем в список для удаления
                const allNormalizedUrls = galleryComponent.galleryImages.map(img => 
                    img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/')
                );
                
                // Обновляем Livewire состояние
                if (livewireComponent) {
                    livewireComponent.set('data.images_to_delete', JSON.stringify(allNormalizedUrls));
                    livewireComponent.set('data.images', JSON.stringify([]));
                    livewireComponent.set('data.original_images', JSON.stringify([]));
                }
                
                // Также обновляем textarea напрямую
                const imagesToDeleteInput = document.querySelector('textarea[wire\\:model="data.images_to_delete"]');
                if (imagesToDeleteInput) {
                    imagesToDeleteInput.value = JSON.stringify(allNormalizedUrls);
                    imagesToDeleteInput.dispatchEvent(new Event('input', { bubbles: true }));
                }
                
                // Визуально очищаем галерею
                galleryComponent.galleryImages = [];
                galleryComponent.originalImages = [];
                
                console.log(`✅ Все ${totalImages} изображений помечены для удаления`);
                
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
                notification.innerHTML = `⏳ ${totalImages} изображений будут удалены при сохранении`;
                document.body.appendChild(notification);
                
                setTimeout(() => {
                    notification.style.animation = 'slideOutRight 0.3s ease-out';
                    setTimeout(() => notification.remove(), 300);
                }, 3000);
                
                // Помечаем форму как "dirty"
                if (formElement) {
                    formElement.setAttribute('data-dirty', 'true');
                }
                
            } catch (error) {
                console.error('❌ Ошибка пометки для удаления:', error);
            }
        };

        window.galleryManager{{ $getRecord()->id }} = function galleryManager{{ $getRecord()->id }}() {
            return {
                galleryImages: [],
                originalImages: [],
                rawImages: @json($images),
                rawOriginalImages: @json($originalImages),
                draggedIndex: null,
                dragOverIndex: null,
                dragDropEnabled: false,
                isReady: false,

                init() {
                    if (window['galleryManager{{ $getRecord()->id }}Initialized']) {
                        return;
                    }
                    window['galleryManager{{ $getRecord()->id }}Initialized'] = true;
                    
                    // Загружаем все изображения сразу без проверки доступности
                    // PHP уже подготовил корректные URL, браузер покажет fallback если что-то не загрузится
                    this.galleryImages = [...this.rawImages];
                    this.originalImages = [...this.rawOriginalImages];
                    this.isReady = true;
                        
                    this.$watch('dragDropEnabled', async (newValue, oldValue) => {
                        if (oldValue === true && newValue === false) {
                            await this.autoSaveOrder();
                        }
                    });
                },

                openGalleryLightbox(index) {
                    if (typeof Fancybox !== 'undefined' && this.galleryImages.length > 0) {
                        const items = this.galleryImages.map((img, idx) => ({
                            src: img,
                            caption: 'Изображение ' + (idx + 1)
                        }));
                        
                        Fancybox.show(items, {
                            startIndex: index,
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

                onDragStart(index, event) {
                    if (!this.dragDropEnabled) return;
                    this.draggedIndex = index;
                    event.dataTransfer.effectAllowed = 'move';
                    event.target.style.opacity = '0.5';
                    console.log('🟡 Drag started:', index);
                },

                onDragEnd(event) {
                    if (!this.dragDropEnabled) return;
                    event.target.style.opacity = '1';
                    this.draggedIndex = null;
                    this.dragOverIndex = null;
                    console.log('🟡 Drag ended');
                },

                onDragOver(index, event) {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                    
                    if (this.draggedIndex !== null && this.draggedIndex !== index) {
                        this.dragOverIndex = index;
                    }
                },

                onDragLeave(index, event) {
                    if (this.dragOverIndex === index) {
                        this.dragOverIndex = null;
                    }
                },

                async onDrop(index, event) {
                    event.preventDefault();
                    
                    if (this.draggedIndex === null || this.draggedIndex === index) {
                        return;
                    }
                    
                    console.log('🟢 Dropping:', this.draggedIndex, '->', index);
                    
                    const newGalleryImages = [...this.galleryImages];
                    const draggedImage = newGalleryImages[this.draggedIndex];
                    newGalleryImages.splice(this.draggedIndex, 1);
                    newGalleryImages.splice(index, 0, draggedImage);
                    this.galleryImages = newGalleryImages;

                    const newOriginalImages = [...this.originalImages];
                    const draggedOriginal = newOriginalImages[this.draggedIndex];
                    newOriginalImages.splice(this.draggedIndex, 1);
                    newOriginalImages.splice(index, 0, draggedOriginal);
                    this.originalImages = newOriginalImages;

                    this.updateLivewireState();
                    
                    this.draggedIndex = null;
                    this.dragOverIndex = null;
                    
                    console.log('✅ Gallery reordered');
                    console.log('New order:', this.galleryImages);

                    // 🔥 АВТОМАТИЧЕСКОЕ СОХРАНЕНИЕ ПОРЯДКА
                    await this.autoSaveOrder();
                },

                updateLivewireState() {
                    const formElement = document.querySelector('form');
                    let livewireComponent = null;
                    
                    if (formElement) {
                        const wireId = formElement.getAttribute('wire:id');
                        if (wireId && window.Livewire) {
                            livewireComponent = window.Livewire.find(wireId);
                        }
                    }
                    
                    if (!livewireComponent) {
                        const allWireElements = document.querySelectorAll('[wire\\:id]');
                        for (const el of allWireElements) {
                            const component = window.Livewire.find(el.getAttribute('wire:id'));
                            if (component && component.data && component.data.images !== undefined) {
                                livewireComponent = component;
                                break;
                            }
                        }
                    }

                    if (livewireComponent) {
                        const normalizedImages = this.galleryImages.map(img => 
                            img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/')
                        );
                        
                        const normalizedOriginals = this.originalImages.map(img => 
                            img ? img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/') : img
                        );

                        livewireComponent.set('data.images', JSON.stringify(normalizedImages));
                        livewireComponent.set('data.original_images', JSON.stringify(normalizedOriginals));

                        const imagesTextarea = document.querySelector('textarea[wire\\:model="data.images"]');
                        if (imagesTextarea) {
                            imagesTextarea.value = JSON.stringify(normalizedImages);
                            imagesTextarea.dispatchEvent(new Event('input', { bubbles: true }));
                        }

                        console.log('✅ Livewire state updated');
                    } else {
                        console.error('❌ Livewire component not found');
                    }
                },

                setAsMainImage(imageUrl) {
                    setAsMainImage{{ $getRecord()->id }}(imageUrl);
                },

                deleteGalleryImage(imageUrl) {
                    deleteGalleryImage{{ $getRecord()->id }}(imageUrl);
                },

                downloadAllOriginals() {
                    window.location.href = '/admin/old-products/download-originals-zip?ids={{ $getRecord()->id }}';
                },

                async autoSaveOrder() {
                    try {
                        const productId = {{ $getRecord()->id }};
                        
                        console.log('💾💾💾 АВТОСОХРАНЕНИЕ ПОРЯДКА ИЗОБРАЖЕНИЙ', {
                            productId,
                            imagesCount: this.galleryImages.length
                        });

                        // Нормализуем пути перед отправкой
                        const normalizedImages = this.galleryImages.map(img => 
                            img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/')
                        );
                        
                        const normalizedOriginals = this.originalImages.map(img => 
                            img ? img.replace(/https?:\/\/[^\/]+/g, '').replace(/\/\//g, '/') : img
                        );

                        const csrfToken = document.querySelector('meta[name="csrf-token"]');
                        
                        const response = await fetch(`/admin/products/${productId}/reorder-images`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken.content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                images: normalizedImages,
                                original_images: normalizedOriginals
                            })
                        });

                        if (response.ok) {
                            const result = await response.json();
                            console.log('✅✅✅ ПОРЯДОК ИЗОБРАЖЕНИЙ АВТОМАТИЧЕСКИ СОХРАНЕН', result);
                            
                            // Показываем уведомление
                            const notification = document.createElement('div');
                            notification.style.cssText = `
                                position: fixed;
                                top: 20px;
                                right: 20px;
                                background: #10b981;
                                color: white;
                                padding: 16px 24px;
                                border-radius: 8px;
                                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                                z-index: 99999;
                                font-weight: 600;
                                font-size: 14px;
                                animation: slideInRight 0.3s ease-out;
                            `;
                            notification.innerHTML = '✅ Порядок изображений сохранен';
                            document.body.appendChild(notification);
                            
                            setTimeout(() => {
                                notification.style.animation = 'slideOutRight 0.3s ease-out';
                                setTimeout(() => notification.remove(), 300);
                            }, 2000);
                            
                            // Убираем флаг "dirty" с формы
                            const formElement = document.querySelector('form');
                            if (formElement) {
                                formElement.removeAttribute('data-dirty');
                            }
                        } else {
                            console.error('❌ Ошибка автосохранения порядка:', response.status);
                            
                            const errorNotification = document.createElement('div');
                            errorNotification.style.cssText = `
                                position: fixed;
                                top: 20px;
                                right: 20px;
                                background: #ef4444;
                                color: white;
                                padding: 16px 24px;
                                border-radius: 8px;
                                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
                                z-index: 99999;
                                font-weight: 600;
                                font-size: 14px;
                            `;
                            errorNotification.innerHTML = '❌ Ошибка сохранения порядка';
                            document.body.appendChild(errorNotification);
                            
                            setTimeout(() => errorNotification.remove(), 4000);
                        }
                    } catch (error) {
                        console.error('❌ Ошибка автосохранения порядка изображений:', error);
                    }
                }
            };
        }
    </script>

