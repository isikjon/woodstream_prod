<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div
        x-data="croppableFileUploadComponent({
            state: $wire.$entangle('{{ $getStatePath() }}'),
            enableCropping: {{ $isCroppingEnabled() ? 'true' : 'false' }},
            fieldName: '{{ $getName() }}',
            isMultiple: {{ $isMultiple() ? 'true' : 'false' }}
        })"
        x-init="init()"
        class="croppable-file-upload-wrapper"
        style="position: relative; z-index: 10; isolation: isolate;"
        @click.stop
    >
        {{-- Кнопка загрузки --}}
        <div class="file-upload-container" @click.stop>
            <input
                type="file"
                x-ref="fileInput"
                @change="handleFileChange($event)"
                @click.stop
                accept="image/*"
                :multiple="isMultiple"
                class="file-upload-input"
            />
        </div>

        {{-- Индикатор загрузки --}}
        <div x-show="uploading" class="upload-progress" style="display:none;">
            <div style="display:flex; align-items:center; gap:8px; padding:8px 12px; background:#fef3c7; border:1px solid #f59e0b; border-radius:6px; margin-top:8px;">
                <svg style="width:16px;height:16px;animation:spin 1s linear infinite;" fill="none" stroke="#f59e0b" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                <span style="font-size:13px; font-weight:600; color:#92400e;" x-text="uploadStatus"></span>
            </div>
        </div>

        {{-- Превью: слайдер для множественных, обычное для одиночных --}}
        <div x-show="previewUrls.length > 0" style="margin-top: 8px;">

            {{-- Слайдер для галереи --}}
            <template x-if="isMultiple && previewUrls.length > 0">
                <div>
                    {{-- Основное большое превью --}}
                    <div style="position:relative; border:2px solid #d1d5db; border-radius:6px; overflow:hidden; background:#f9fafb; aspect-ratio:4/3; max-height:240px; display:flex; align-items:center; justify-content:center;">
                        <img :src="previewUrls[activeSlide] || ''" style="max-width:100%; max-height:100%; object-fit:contain;" :alt="'Фото ' + (activeSlide + 1)">
                        {{-- Навигация стрелки --}}
                        <button x-show="previewUrls.length > 1" @click.prevent.stop="prevSlide()" type="button"
                                style="position:absolute; left:4px; top:50%; transform:translateY(-50%); width:28px; height:28px; background:rgba(0,0,0,0.6); color:#fff; border:none; border-radius:50%; cursor:pointer; font-size:14px; display:flex; align-items:center; justify-content:center;">
                            ‹
                        </button>
                        <button x-show="previewUrls.length > 1" @click.prevent.stop="nextSlide()" type="button"
                                style="position:absolute; right:4px; top:50%; transform:translateY(-50%); width:28px; height:28px; background:rgba(0,0,0,0.6); color:#fff; border:none; border-radius:50%; cursor:pointer; font-size:14px; display:flex; align-items:center; justify-content:center;">
                            ›
                        </button>
                        {{-- Оверлей кнопки --}}
                        <div style="position:absolute; top:4px; right:4px; display:flex; gap:4px;">
                            <button type="button" @click.prevent.stop="recropImage(activeSlide)" class="slide-action-btn" title="Перекадрировать">✂️</button>
                            <button type="button" @click.prevent.stop="removeImage(activeSlide)" class="slide-action-btn slide-action-delete" title="Удалить">🗑️</button>
                        </div>
                        {{-- Счётчик --}}
                        <div style="position:absolute; bottom:4px; left:50%; transform:translateX(-50%); background:rgba(0,0,0,0.7); color:#fbbf24; padding:2px 10px; border-radius:10px; font-size:11px; font-weight:700;">
                            <span x-text="(activeSlide + 1) + ' / ' + previewUrls.length"></span>
                        </div>
                    </div>

                    {{-- Миниатюры --}}
                    <div style="display:flex; gap:4px; margin-top:6px; overflow-x:auto; padding:4px 0;" class="thumb-strip">
                        <template x-for="(preview, index) in previewUrls" :key="'thumb-' + index">
                            <div @click.prevent.stop="activeSlide = index"
                                 style="flex-shrink:0; width:48px; height:48px; border-radius:4px; overflow:hidden; cursor:pointer; transition:all 0.15s;"
                                 :style="index === activeSlide ? 'border:2px solid #fbbf24; opacity:1;' : 'border:2px solid #d1d5db; opacity:0.6;'"
                                 :draggable="true"
                                 @dragstart="onDragStart(index, $event)"
                                 @dragend="onDragEnd($event)"
                                 @dragover="onDragOver(index, $event)"
                                 @dragleave="onDragLeave(index, $event)"
                                 @drop="onDrop(index, $event)"
                                 :class="{ 'thumb-dragover': dragOverIndex === index }">
                                <img :src="preview" style="width:100%; height:100%; object-fit:cover; display:block; pointer-events:none;">
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            {{-- Одиночное превью (аватарка) --}}
            <template x-if="!isMultiple && previewUrls.length > 0">
                <div style="position:relative; display:inline-block;">
                    <img :src="previewUrls[0]" style="max-width:200px; max-height:200px; border-radius:6px; border:2px solid #d1d5db;">
                    <div style="position:absolute; top:4px; right:4px; display:flex; gap:4px;">
                        <button type="button" @click.prevent.stop="recropImage(0)" class="slide-action-btn" title="Перекадрировать">✂️</button>
                        <button type="button" @click.prevent.stop="removeImage(0)" class="slide-action-btn slide-action-delete" title="Удалить">🗑️</button>
                    </div>
                </div>
            </template>

            {{-- Счётчик --}}
            <div style="margin-top:4px;">
                <span style="font-size:12px; color:#6b7280;">
                    Загружено: <strong x-text="previewUrls.length"></strong>
                </span>
            </div>
        </div>
    </div>
</x-dynamic-component>

@once
    @push('scripts')
    <script>
        function croppableFileUploadComponent(config) {
            return {
                state: config.state,
                enableCropping: config.enableCropping,
                fieldName: config.fieldName,
                isMultiple: config.isMultiple,
                previewUrls: [],
                originalUrls: [],  // Оригиналы без watermark — для перекадрирования
                uploading: false,
                uploadStatus: '',
                activeSlide: 0,
                draggedIndex: null,
                dragOverIndex: null,

                init() {
                    if (this.isMultiple && !Array.isArray(this.state)) {
                        this.state = [];
                    }

                    if (this.state) {
                        if (Array.isArray(this.state) && this.state.length > 0) {
                            this.previewUrls = this.state.map(path => this.toUrl(path));
                            // Пытаемся вычислить original пути
                            this.originalUrls = this.state.map(path => {
                                const p = String(path);
                                if (p.includes('images/uploads/') && !p.includes('/originals/')) {
                                    return p.replace('images/uploads/', 'images/uploads/originals/');
                                }
                                return p;
                            });
                        } else if (typeof this.state === 'string' && this.state.length > 0 && !this.isMultiple) {
                            this.previewUrls = [this.toUrl(this.state)];
                            const p = String(this.state);
                            this.originalUrls = [p.includes('images/uploads/') && !p.includes('/originals/')
                                ? p.replace('images/uploads/', 'images/uploads/originals/') : p];
                        }
                    }
                },

                toUrl(path) {
                    if (!path) return '';
                    if (path.startsWith('http') || path.startsWith('data:')) return path;
                    return path.startsWith('/') ? path : '/' + path;
                },

                // Слайдер навигация
                prevSlide() {
                    this.activeSlide = this.activeSlide > 0 ? this.activeSlide - 1 : this.previewUrls.length - 1;
                },
                nextSlide() {
                    this.activeSlide = this.activeSlide < this.previewUrls.length - 1 ? this.activeSlide + 1 : 0;
                },

                handleFileChange(event) {
                    const files = Array.from(event.target.files).filter(f => f.type.startsWith('image/'));
                    if (files.length === 0) return;
                    this.$refs.fileInput.value = '';

                    if (this.isMultiple) {
                        this.uploadFilesDirect(files);
                    } else {
                        this.openCropperForAvatar(files[0]);
                    }
                },

                // === ГАЛЕРЕЯ: Прямая загрузка без кропа ===
                async uploadFilesDirect(files) {
                    this.uploading = true;
                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                    if (!csrfToken) return;

                    for (let i = 0; i < files.length; i++) {
                        this.uploadStatus = `Загрузка ${i + 1} из ${files.length}...`;

                        try {
                            const formData = new FormData();
                            formData.append('image', files[i]);

                            const response = await fetch('/admin/crop-image/upload-direct', {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': csrfToken.content,
                                    'Accept': 'application/json'
                                },
                                body: formData
                            });

                            if (!response.ok) continue;

                            const result = await response.json();
                            if (result.success) {
                                const previewUrl = result.url || ('/' + result.path);
                                const originalUrl = result.original_url || result.original_path
                                    ? ('/' + (result.original_path || result.path))
                                    : previewUrl;

                                if (!Array.isArray(this.state)) this.state = [];
                                this.state = [...this.state, result.path];
                                this.previewUrls = [...this.previewUrls, previewUrl];
                                this.originalUrls = [...this.originalUrls, originalUrl];
                                this.activeSlide = this.previewUrls.length - 1;
                            }
                        } catch (error) {
                            console.error('Upload error:', error);
                        }
                    }

                    this.uploading = false;
                    this.uploadStatus = '';
                },

                // === АВАТАРКА: Кропер ===
                openCropperForAvatar(file) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        window.dispatchEvent(new CustomEvent('open-cropper', {
                            detail: {
                                imageUrl: e.target.result,
                                fieldName: this.fieldName,
                                callback: (cropData) => {
                                    this.handleCroppedImage(cropData);
                                }
                            }
                        }));
                    };
                    reader.readAsDataURL(file);
                },

                async handleCroppedImage(cropData) {
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]');
                        if (!csrfToken) return;

                        const body = cropData.images
                            ? { images: cropData.images }
                            : { image: cropData.dataUrl };

                        const response = await fetch('/admin/crop-image/upload', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken.content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify(body)
                        });

                        if (!response.ok) return;

                        const result = await response.json();
                        if (result.success) {
                            const previewUrl = result.url || ('/' + result.path);
                            const originalUrl = result.original_path ? ('/' + result.original_path) : previewUrl;

                            if (this.isMultiple) {
                                if (!Array.isArray(this.state)) this.state = [];
                                this.state = [...this.state, result.path];
                                this.previewUrls = [...this.previewUrls, previewUrl];
                                this.originalUrls = [...this.originalUrls, originalUrl];
                                this.activeSlide = this.previewUrls.length - 1;
                            } else {
                                this.state = result.path;
                                this.previewUrls = [previewUrl];
                                this.originalUrls = [originalUrl];
                            }

                            if (result.avatar_sizes) {
                                const el = document.querySelector('input[data-avatar-sizes-input]');
                                if (el) {
                                    el.value = JSON.stringify(result.avatar_sizes);
                                    el.dispatchEvent(new Event('input', { bubbles: true }));
                                }
                            }

                            window.dispatchEvent(new CustomEvent('close-cropper-modal'));
                        }
                    } catch (error) {
                        console.error('Crop save error:', error);
                    }
                },

                // === Перекадрирование: использует ОРИГИНАЛ без watermark ===
                async recropImage(index) {
                    if (index >= this.previewUrls.length) return;

                    // Берём ОРИГИНАЛ (без watermark) для перекадрирования
                    const originalPath = this.originalUrls[index] || this.previewUrls[index];
                    const imageUrl = this.toUrl(originalPath);

                    window.dispatchEvent(new CustomEvent('open-cropper', {
                        detail: {
                            imageUrl: imageUrl,
                            fieldName: this.fieldName,
                            callback: async (cropData) => {
                                try {
                                    const csrfToken = document.querySelector('meta[name="csrf-token"]');
                                    const body = cropData.images
                                        ? { images: cropData.images }
                                        : { image: cropData.dataUrl };

                                    const response = await fetch('/admin/crop-image/upload', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'X-CSRF-TOKEN': csrfToken.content,
                                            'Accept': 'application/json'
                                        },
                                        body: JSON.stringify(body)
                                    });

                                    const result = await response.json();
                                    if (result.success) {
                                        const previewUrl = result.url || ('/' + result.path);
                                        // Обновляем превью, но оригинал НЕ меняем (он всегда чистый)
                                        const newPreviews = [...this.previewUrls];
                                        newPreviews[index] = previewUrl;
                                        this.previewUrls = newPreviews;

                                        if (this.isMultiple) {
                                            const newState = [...this.state];
                                            newState[index] = result.path;
                                            this.state = newState;
                                        } else {
                                            this.state = result.path;
                                        }

                                        if (result.avatar_sizes) {
                                            const el = document.querySelector('input[data-avatar-sizes-input]');
                                            if (el) {
                                                el.value = JSON.stringify(result.avatar_sizes);
                                                el.dispatchEvent(new Event('input', { bubbles: true }));
                                            }
                                        }
                                    }
                                } catch (error) {
                                    console.error('Recrop error:', error);
                                }
                            }
                        }
                    }));
                },

                removeImage(index) {
                    const newPreviews = [...this.previewUrls];
                    newPreviews.splice(index, 1);
                    this.previewUrls = newPreviews;

                    const newOriginals = [...this.originalUrls];
                    newOriginals.splice(index, 1);
                    this.originalUrls = newOriginals;

                    if (this.isMultiple) {
                        if (Array.isArray(this.state)) {
                            const newState = [...this.state];
                            newState.splice(index, 1);
                            this.state = newState;
                        }
                        if (this.activeSlide >= this.previewUrls.length) {
                            this.activeSlide = Math.max(0, this.previewUrls.length - 1);
                        }
                    } else {
                        this.state = '';
                        this.previewUrls = [];
                        this.originalUrls = [];
                    }
                },

                // === Drag & Drop ===
                onDragStart(index, event) {
                    this.draggedIndex = index;
                    event.dataTransfer.effectAllowed = 'move';
                    event.target.style.opacity = '0.4';
                },
                onDragEnd(event) {
                    event.target.style.opacity = '1';
                    this.draggedIndex = null;
                    this.dragOverIndex = null;
                },
                onDragOver(index, event) {
                    event.preventDefault();
                    event.dataTransfer.dropEffect = 'move';
                    if (this.draggedIndex !== null && this.draggedIndex !== index) {
                        this.dragOverIndex = index;
                    }
                },
                onDragLeave(index, event) {
                    if (this.dragOverIndex === index) this.dragOverIndex = null;
                },
                onDrop(index, event) {
                    event.preventDefault();
                    if (this.draggedIndex === null || this.draggedIndex === index) return;

                    // Reorder previews
                    const np = [...this.previewUrls];
                    const dp = np.splice(this.draggedIndex, 1)[0];
                    np.splice(index, 0, dp);
                    this.previewUrls = np;

                    // Reorder originals
                    const no = [...this.originalUrls];
                    const dor = no.splice(this.draggedIndex, 1)[0];
                    no.splice(index, 0, dor);
                    this.originalUrls = no;

                    // Reorder state
                    if (this.isMultiple && Array.isArray(this.state)) {
                        const ns = [...this.state];
                        const ds = ns.splice(this.draggedIndex, 1)[0];
                        ns.splice(index, 0, ds);
                        this.state = ns;
                    }

                    this.activeSlide = index;
                    this.draggedIndex = null;
                    this.dragOverIndex = null;
                }
            }
        }
    </script>
    @endpush
@endonce

<style>
@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

.slide-action-btn {
    width: 28px;
    height: 28px;
    font-size: 14px;
    border-radius: 4px;
    border: 1px solid rgba(0,0,0,0.3);
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(255,255,255,0.9);
    backdrop-filter: blur(4px);
    padding: 0;
    line-height: 1;
    transition: all 0.15s;
}

.slide-action-btn:hover {
    transform: scale(1.1);
}

.slide-action-delete:hover {
    background: #ef4444;
}

.thumb-strip::-webkit-scrollbar {
    height: 4px;
}
.thumb-strip::-webkit-scrollbar-thumb {
    background: #fbbf24;
    border-radius: 2px;
}

.thumb-dragover {
    border-color: #fbbf24 !important;
    opacity: 1 !important;
    transform: scale(1.1);
}
</style>
