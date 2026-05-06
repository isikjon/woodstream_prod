@php
    $settings = \App\Filament\Pages\WatermarkSettings::getSettings();
    $watermarkService = app(\App\Services\WatermarkService::class);
@endphp

<x-filament-panels::page>
    <div x-data="watermarkSettingsComponent({{ json_encode($settings) }})" x-init="init()">
        <div style="max-width: 800px;">
            {{-- Статус --}}
            <div style="display:flex; align-items:center; gap:12px; margin-bottom:24px; padding:16px; background:#f9fafb; border-radius:8px; border:1px solid #e5e7eb;">
                <div style="font-size:14px; font-weight:600; color:#374151;">Водяной знак:</div>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" x-model="enabled" @change="save()"
                           style="width:18px; height:18px; border-radius:4px; border:2px solid #d1d5db; cursor:pointer;">
                    <span x-text="enabled ? 'Включён' : 'Выключен'" :style="enabled ? 'color:#059669; font-weight:600;' : 'color:#dc2626; font-weight:600;'"></span>
                </label>
                @if($watermarkService->isConfigured())
                    <span style="font-size:12px; color:#059669; background:#ecfdf5; padding:2px 8px; border-radius:4px;">Файл найден</span>
                @else
                    <span style="font-size:12px; color:#dc2626; background:#fef2f2; padding:2px 8px; border-radius:4px;">Файл не найден</span>
                @endif
            </div>

            <div x-show="enabled" x-transition style="display:flex; flex-direction:column; gap:24px;">
                {{-- Размер --}}
                <div style="padding:16px; background:#fff; border:1px solid #e5e7eb; border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <label style="font-size:14px; font-weight:600; color:#374151;">Размер водяного знака</label>
                        <span style="font-size:14px; font-weight:700; color:#fbbf24; background:#1a1a2e; padding:4px 12px; border-radius:4px;" x-text="Math.round(scale * 100) + '%'"></span>
                    </div>
                    <input type="range" x-model.number="scale" min="0.1" max="1" step="0.05" @change="save()"
                           style="width:100%; height:6px; appearance:none; background:#e5e7eb; border-radius:3px; cursor:pointer; accent-color:#fbbf24;">
                    <div style="display:flex; justify-content:space-between; margin-top:4px;">
                        <span style="font-size:11px; color:#9ca3af;">10% — маленький</span>
                        <span style="font-size:11px; color:#9ca3af;">100% — на всю ширину</span>
                    </div>
                </div>

                {{-- Прозрачность --}}
                <div style="padding:16px; background:#fff; border:1px solid #e5e7eb; border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                        <label style="font-size:14px; font-weight:600; color:#374151;">Прозрачность</label>
                        <span style="font-size:14px; font-weight:700; color:#fbbf24; background:#1a1a2e; padding:4px 12px; border-radius:4px;" x-text="opacity + '%'"></span>
                    </div>
                    <input type="range" x-model.number="opacity" min="0" max="100" step="5" @change="save()"
                           style="width:100%; height:6px; appearance:none; background:#e5e7eb; border-radius:3px; cursor:pointer; accent-color:#fbbf24;">
                    <div style="display:flex; justify-content:space-between; margin-top:4px;">
                        <span style="font-size:11px; color:#9ca3af;">0% — невидимый</span>
                        <span style="font-size:11px; color:#9ca3af;">100% — полностью видимый</span>
                    </div>
                </div>

                {{-- Быстрые пресеты --}}
                <div style="padding:16px; background:#fff; border:1px solid #e5e7eb; border-radius:8px;">
                    <label style="font-size:14px; font-weight:600; color:#374151; margin-bottom:12px; display:block;">Быстрые настройки</label>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" @click="applyPreset(0.3, 30)" class="preset-btn">Незаметный</button>
                        <button type="button" @click="applyPreset(0.5, 50)" class="preset-btn">Средний</button>
                        <button type="button" @click="applyPreset(0.7, 70)" class="preset-btn">Заметный</button>
                        <button type="button" @click="applyPreset(1.0, 100)" class="preset-btn">Максимальный</button>
                    </div>
                </div>
            </div>

            {{-- Статус сохранения --}}
            <div x-show="saveStatus" x-transition style="margin-top:16px; padding:10px 16px; border-radius:6px;"
                 :style="saveStatus === 'saved' ? 'background:#ecfdf5; border:1px solid #059669; color:#059669;' : 'background:#fef2f2; border:1px solid #dc2626; color:#dc2626;'">
                <span x-text="saveStatus === 'saved' ? 'Настройки сохранены. Применятся к новым загрузкам.' : 'Ошибка сохранения'"></span>
            </div>

            {{-- Примечание --}}
            <div style="margin-top:20px; padding:12px 16px; background:#fef3c7; border:1px solid #f59e0b; border-radius:8px; font-size:13px; color:#92400e;">
                <strong>Важно:</strong> Изменения применяются только к новым загрузкам. Уже загруженные изображения не изменяются.
            </div>
        </div>
    </div>

    <style>
        .preset-btn {
            padding: 8px 16px;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s;
        }
        .preset-btn:hover {
            background: #fbbf24;
            color: #000;
            border-color: #fbbf24;
        }
    </style>

    <script>
        function watermarkSettingsComponent(initial) {
            return {
                scale: initial.scale || 1.0,
                opacity: initial.opacity || 100,
                enabled: initial.enabled !== undefined ? initial.enabled : true,
                saveStatus: '',

                init() {},

                applyPreset(s, o) {
                    this.scale = s;
                    this.opacity = o;
                    this.save();
                },

                async save() {
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]');
                        const response = await fetch('/admin/watermark-settings/save', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken ? csrfToken.content : '',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                scale: this.scale,
                                opacity: this.opacity,
                                enabled: this.enabled
                            })
                        });

                        if (response.ok) {
                            this.saveStatus = 'saved';
                        } else {
                            this.saveStatus = 'error';
                        }

                        setTimeout(() => { this.saveStatus = ''; }, 3000);
                    } catch (e) {
                        this.saveStatus = 'error';
                        setTimeout(() => { this.saveStatus = ''; }, 3000);
                    }
                }
            };
        }
    </script>
</x-filament-panels::page>
