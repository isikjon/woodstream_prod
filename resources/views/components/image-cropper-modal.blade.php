@php
    $imageSizes = config('product_images.sizes', [
        'product' => ['width' => 600, 'height' => 800, 'label' => 'Товар (3:4)'],
        'catalog' => ['width' => 520, 'height' => 390, 'label' => 'Каталог (4:3)'],
        'home' => ['width' => 360, 'height' => 360, 'label' => 'Главная (1:1)'],
        'admin' => ['width' => 200, 'height' => 260, 'label' => 'Админка (3:4)'],
    ]);
@endphp
<div x-data="imageCropperModal({{ json_encode($imageSizes) }})"
     x-init="init()"
     @open-cropper.window="openCropper($event.detail)"
     @open-multi-cropper.window="openMultiCropper($event.detail)"
     class="image-cropper-wrapper">

    <div x-show="isOpen"
         x-cloak
         @click="closeModal()"
         style="display: none; position: fixed; inset: 0; z-index: 9999; background: rgba(0, 0, 0, 0.85); overflow-y: auto; padding: 20px;">

        <div @click.stop
             x-show="isOpen"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="cropper-modal-content"
             style="width: 100%; max-width: 1500px; max-height: 95vh; background: #1a1a2e; border: 2px solid #fbbf24; border-radius: 12px; box-shadow: 0 25px 80px rgba(0, 0, 0, 0.6); margin: 0 auto; display: flex; flex-direction: column;">

            {{-- Header --}}
            <div style="padding: 12px 20px; border-bottom: 2px solid #fbbf24; background: #16213e; flex-shrink: 0; border-radius: 10px 10px 0 0;">
                <div style="display: flex; align-items: center; justify-content: space-between;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <h3 style="font-size: 16px; font-weight: 700; color: #fff; margin: 0;">
                            Кадрирование <span x-show="images.length > 1" x-text="`(${currentIndex + 1} из ${images.length})`" style="color: #fbbf24;"></span>
                        </h3>
                        <span style="background: #fbbf24; color: #000; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;">
                            Свободное кадрирование
                        </span>
                    </div>
                    <button @click="closeModal()" type="button"
                            style="width: 32px; height: 32px; border: 2px solid #fbbf24; border-radius: 6px; background: transparent; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 20px; font-weight: 700; color: #fbbf24;">×</button>
                </div>
            </div>

            {{-- Body --}}
            <div style="padding: 16px 20px; overflow-y: auto; flex: 1; min-height: 0; display: flex; gap: 20px;">
                <template x-if="currentImage">
                    <div style="display: flex; gap: 20px; width: 100%; flex-wrap: nowrap;">
                        {{-- Cropper area --}}
                        <div style="flex: 1; min-width: 500px; display: flex; flex-direction: column; gap: 10px;">
                            <div class="crop-container" id="crop-container"
                                 style="position: relative; border: 2px solid #333; border-radius: 8px; overflow: hidden; background: #0f0f23; height: 480px;">
                                <img :src="currentImage.url" id="crop-image" alt="Crop" style="max-width: 100%; max-height: 100%; display: block;">
                            </div>

                            {{-- Controls --}}
                            <div style="display: flex; gap: 6px; align-items: center; justify-content: center; background: #16213e; padding: 8px 12px; border-radius: 8px; border: 1px solid #333; flex-wrap: wrap;">
                                <span style="color: #888; font-size: 11px; margin-right: 6px;">Масштаб:</span>
                                <button @click="zoomTo(0.25)" type="button" class="zoom-btn" :class="{ 'active': Math.abs(currentZoom - 0.25) < 0.05 }">25%</button>
                                <button @click="zoomTo(0.5)" type="button" class="zoom-btn" :class="{ 'active': Math.abs(currentZoom - 0.5) < 0.05 }">50%</button>
                                <button @click="zoomTo(0.75)" type="button" class="zoom-btn" :class="{ 'active': Math.abs(currentZoom - 0.75) < 0.05 }">75%</button>
                                <button @click="zoomTo(1)" type="button" class="zoom-btn" :class="{ 'active': Math.abs(currentZoom - 1) < 0.05 }">100%</button>
                                <button @click="zoomTo(1.5)" type="button" class="zoom-btn" :class="{ 'active': Math.abs(currentZoom - 1.5) < 0.05 }">150%</button>
                                <span style="color: #444; margin: 0 4px;">|</span>
                                <button @click="zoomStep(0.1)" type="button" class="zoom-btn" title="Увеличить">+</button>
                                <button @click="zoomStep(-0.1)" type="button" class="zoom-btn" title="Уменьшить">−</button>
                                <span style="color: #444; margin: 0 4px;">|</span>
                                <button @click="rotateCrop(-90)" type="button" class="zoom-btn" title="Повернуть влево">↶</button>
                                <button @click="rotateCrop(90)" type="button" class="zoom-btn" title="Повернуть вправо">↷</button>
                                <button @click="flipH()" type="button" class="zoom-btn" title="Отразить по горизонтали">↔</button>
                                <button @click="flipV()" type="button" class="zoom-btn" title="Отразить по вертикали">↕</button>
                                <span style="color: #444; margin: 0 4px;">|</span>
                                <button @click="resetCrop()" type="button" class="zoom-btn" title="Сброс">↺</button>
                            </div>
                        </div>

                        {{-- Preview panel — для всех режимов --}}
                        <div style="flex: 0 0 340px;">
                            <div style="font-size: 13px; font-weight: 700; margin-bottom: 10px; color: #fff;">Превью для сайта</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                <template x-for="(cfg, key) in imageSizes" :key="key">
                                    <div style="border: 2px solid #333; border-radius: 6px; overflow: hidden; background: #0f0f23;">
                                        <div style="padding: 4px 8px; font-size: 10px; font-weight: 600; background: #fbbf24; color: #000;" x-text="cfg.label"></div>
                                        <div style="padding: 4px; display: flex; justify-content: center; align-items: center; min-height: 60px; background: #1a1a2e;">
                                            <canvas :id="'preview-' + key" :width="cfg.width" :height="cfg.height"
                                                    style="max-width: 100%; height: auto; border: 1px solid #333; border-radius: 3px;"></canvas>
                                        </div>
                                        <div style="padding: 3px 8px; font-size: 9px; color: #888; text-align: center;" x-text="cfg.width + '×' + cfg.height"></div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- Footer --}}
            <div style="padding: 10px 20px; background: #16213e; border-top: 2px solid #fbbf24; display: flex; justify-content: space-between; align-items: center; flex-shrink: 0; border-radius: 0 0 10px 10px;">
                <div style="font-size: 11px; font-weight: 600; color: #888;">
                    <span x-show="images.length > 1" x-text="'Обработано: ' + processedCount + ' из ' + images.length"></span>
                    <span style="margin-left: 12px; color: #fbbf24;" x-text="'Масштаб: ' + Math.round(currentZoom * 100) + '%'"></span>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button @click="closeModal()" type="button"
                            style="padding: 8px 16px; font-size: 13px; font-weight: 600; color: #fff; background: transparent; border: 2px solid #666; border-radius: 6px; cursor: pointer;">
                        Отмена
                    </button>
                    <button @click="saveAllCrops()" type="button"
                            style="padding: 8px 24px; font-size: 13px; font-weight: 700; color: #000; background: #fbbf24; border: 2px solid #fbbf24; border-radius: 6px; cursor: pointer;">
                        Сохранить
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.css">
<script src="https://cdn.jsdelivr.net/npm/cropperjs@1.6.2/dist/cropper.min.js"></script>
<script>
function imageCropperModal(imageSizesParam) {
    const imageSizes = imageSizesParam || {
        product: { width: 600, height: 800, label: 'Товар (3:4)' },
        catalog: { width: 520, height: 390, label: 'Каталог (4:3)' },
        home: { width: 360, height: 360, label: 'Главная (1:1)' },
        admin: { width: 200, height: 260, label: 'Админка (3:4)' }
    };

    return {
        isOpen: false,
        images: [],
        currentIndex: 0,
        cropper: null,
        callback: null,
        fieldName: null,
        processedCount: 0,
        imageSizes: imageSizes,
        currentZoom: 1,
        scaleX: 1,
        scaleY: 1,

        get currentImage() {
            return this.images[this.currentIndex] || null;
        },

        get isAvatarMode() {
            return this.fieldName === 'avatar_upload';
        },

        init() {
            window.addEventListener('close-cropper-modal', () => this.closeModal());
        },

        openCropper(data) {
            this.images = [{ url: data.imageUrl, processed: false }];
            this.currentIndex = 0;
            this.callback = data.callback;
            this.fieldName = data.fieldName;
            this.processedCount = 0;
            this.currentZoom = 1;
            this.scaleX = 1;
            this.scaleY = 1;
            this.isOpen = true;
            this.$nextTick(() => this.initCropper());
        },

        openMultiCropper(data) {
            this.images = data.imageUrls.map(url => ({ url, processed: false }));
            this.currentIndex = 0;
            this.callback = data.callback;
            this.fieldName = data.fieldName;
            this.processedCount = 0;
            this.currentZoom = 1;
            this.scaleX = 1;
            this.scaleY = 1;
            this.isOpen = true;
            this.$nextTick(() => this.initCropper());
        },

        initCropper() {
            const image = document.getElementById('crop-image');
            if (!image) return;

            if (this.cropper) {
                try { this.cropper.destroy(); } catch (e) {}
                this.cropper = null;
            }

            const self = this;

            // viewMode: 0 — свободный зум в обе стороны (включая уменьшение)
            this.cropper = new Cropper(image, {
                viewMode: 0,
                dragMode: 'move',
                aspectRatio: NaN,
                autoCropArea: 1,
                restore: false,
                guides: true,
                center: true,
                highlight: false,
                cropBoxMovable: true,
                cropBoxResizable: true,
                toggleDragModeOnDblclick: true,
                minContainerWidth: 400,
                minContainerHeight: 300,
                minCropBoxWidth: 50,
                minCropBoxHeight: 50,
                background: true,
                modal: true,
                ready: function() {
                    // Запоминаем начальный зум-рейшн
                    const containerData = self.cropper.getContainerData();
                    const imageData = self.cropper.getImageData();
                    self.currentZoom = imageData.width / imageData.naturalWidth;
                    self.updatePreviews();
                },
                crop: function() {
                    self.updatePreviews();
                },
                zoom: function(e) {
                    self.currentZoom = e.detail.ratio;
                    // Минимум 5%, максимум 500%
                    if (e.detail.ratio < 0.05) {
                        e.preventDefault();
                        self.cropper.zoomTo(0.05);
                        self.currentZoom = 0.05;
                    }
                    if (e.detail.ratio > 5) {
                        e.preventDefault();
                        self.cropper.zoomTo(5);
                        self.currentZoom = 5;
                    }
                }
            });
        },

        zoomTo(ratio) {
            if (!this.cropper) return;
            this.cropper.zoomTo(ratio);
            this.currentZoom = ratio;
        },

        zoomStep(delta) {
            if (!this.cropper) return;
            let newZoom = this.currentZoom + delta;
            newZoom = Math.max(0.05, Math.min(5, newZoom));
            this.cropper.zoomTo(newZoom);
            this.currentZoom = newZoom;
        },

        rotateCrop(deg) {
            if (!this.cropper) return;
            this.cropper.rotate(deg);
        },

        flipH() {
            if (!this.cropper) return;
            this.scaleX = this.scaleX * -1;
            this.cropper.scaleX(this.scaleX);
        },

        flipV() {
            if (!this.cropper) return;
            this.scaleY = this.scaleY * -1;
            this.cropper.scaleY(this.scaleY);
        },

        resetCrop() {
            if (!this.cropper) return;
            this.cropper.reset();
            const imageData = this.cropper.getImageData();
            this.currentZoom = imageData.width / imageData.naturalWidth;
            this.scaleX = 1;
            this.scaleY = 1;
        },

        updatePreviews() {
            if (!this.cropper || !this.currentImage) return;

            for (const key of Object.keys(this.imageSizes)) {
                const cfg = this.imageSizes[key];
                const previewCanvas = document.getElementById('preview-' + key);
                if (!previewCanvas) continue;

                try {
                    const resultCanvas = this.cropper.getCroppedCanvas({
                        width: cfg.width,
                        height: cfg.height,
                        imageSmoothingEnabled: true,
                        imageSmoothingQuality: 'high',
                    });

                    if (resultCanvas) {
                        const ctx = previewCanvas.getContext('2d');
                        previewCanvas.width = cfg.width;
                        previewCanvas.height = cfg.height;
                        ctx.clearRect(0, 0, cfg.width, cfg.height);
                        ctx.drawImage(resultCanvas, 0, 0);
                    }
                } catch (e) {}
            }
        },

        saveCurrentCrop() {
            if (!this.cropper || !this.currentImage) return null;

            if (this.isAvatarMode) {
                // Аватарка: сохраняем 4 разных размера для разных контекстов
                const images = {};
                for (const key of Object.keys(this.imageSizes)) {
                    const cfg = this.imageSizes[key];
                    try {
                        const canvas = this.cropper.getCroppedCanvas({
                            width: cfg.width,
                            height: cfg.height,
                            imageSmoothingEnabled: true,
                            imageSmoothingQuality: 'high',
                        });
                        if (canvas) {
                            images[key] = canvas.toDataURL('image/jpeg', 0.92);
                        }
                    } catch (e) {}
                }
                return { images, dataUrl: images.product || images.admin, fieldName: this.fieldName };
            }

            // Галерея: сохраняем в оригинальных пропорциях выделенной области
            try {
                const canvas = this.cropper.getCroppedCanvas({
                    imageSmoothingEnabled: true,
                    imageSmoothingQuality: 'high',
                });

                if (!canvas) return null;

                // Ограничиваем максимальный размер до 1600px по большей стороне
                let finalCanvas = canvas;
                const maxDim = 1600;
                if (canvas.width > maxDim || canvas.height > maxDim) {
                    const scale = maxDim / Math.max(canvas.width, canvas.height);
                    const newW = Math.round(canvas.width * scale);
                    const newH = Math.round(canvas.height * scale);
                    finalCanvas = document.createElement('canvas');
                    finalCanvas.width = newW;
                    finalCanvas.height = newH;
                    const ctx = finalCanvas.getContext('2d');
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                    ctx.drawImage(canvas, 0, 0, newW, newH);
                }

                return {
                    dataUrl: finalCanvas.toDataURL('image/jpeg', 0.92),
                    fieldName: this.fieldName
                };
            } catch (e) {
                return null;
            }
        },

        async saveAllCrops() {
            const results = [];

            for (let i = 0; i < this.images.length; i++) {
                if (this.currentIndex !== i) {
                    this.currentIndex = i;
                    await this.$nextTick();
                    this.initCropper();
                    await this.$nextTick();
                    await new Promise(r => setTimeout(r, 300));
                }

                if (this.cropper) {
                    const result = this.saveCurrentCrop();
                    if (result) {
                        results.push(result);
                        this.images[i].processed = true;
                    }
                }
            }

            if (this.callback) {
                this.callback(this.images.length === 1 ? results[0] : results);
            }
            this.closeModal();
        },

        closeModal() {
            if (this.cropper) {
                try { this.cropper.destroy(); } catch (e) {}
                this.cropper = null;
            }
            this.isOpen = false;
            this.images = [];
            this.currentIndex = 0;
            this.callback = null;
            this.processedCount = 0;
            this.currentZoom = 1;
            this.scaleX = 1;
            this.scaleY = 1;
        }
    };
}
</script>

<style>
[x-cloak] { display: none !important; }

.zoom-btn {
    padding: 5px 10px;
    font-size: 11px;
    font-weight: 600;
    color: #ccc;
    background: #2a2a4a;
    border: 1px solid #444;
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.15s;
    min-width: 36px;
}

.zoom-btn:hover {
    background: #3a3a5a;
    border-color: #fbbf24;
    color: #fff;
}

.zoom-btn.active {
    background: #fbbf24;
    color: #000;
    border-color: #fbbf24;
}

.cropper-container {
    background: #1a1a2e !important;
}

.cropper-bg {
    background-image: none !important;
    background: repeating-conic-gradient(#2a2a4a 0% 25%, #1a1a2e 0% 50%) 50% / 20px 20px !important;
}

.cropper-modal {
    background: rgba(0, 0, 0, 0.6) !important;
}

.cropper-view-box {
    outline: 2px solid #fbbf24 !important;
    outline-color: #fbbf24 !important;
}

.cropper-line {
    background-color: #fbbf24 !important;
}

.cropper-point {
    background-color: #fbbf24 !important;
    width: 10px !important;
    height: 10px !important;
}

.cropper-point.point-se {
    width: 12px !important;
    height: 12px !important;
}

.cropper-dashed {
    border-color: rgba(251, 191, 36, 0.5) !important;
}

.cropper-center::before,
.cropper-center::after {
    background-color: #fbbf24 !important;
}

.cropper-face {
    background-color: rgba(251, 191, 36, 0.1) !important;
}
</style>
