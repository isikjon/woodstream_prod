<?php

namespace App\Filament\Forms\Components;

use Filament\Forms\Components\FileUpload;
use Illuminate\Support\Arr;

class CroppableFileUpload extends FileUpload
{
    protected string $view = 'filament.forms.components.croppable-file-upload';

    protected bool $enableCropping = true;
    protected string $cropAspectRatio = 'auto';

    public function enableCropping(bool $condition = true): static
    {
        $this->enableCropping = $condition;
        return $this;
    }

    public function cropAspectRatio(string $ratio): static
    {
        $this->cropAspectRatio = $ratio;
        return $this;
    }

    public function isCroppingEnabled(): bool
    {
        return $this->enableCropping;
    }

    public function getCropAspectRatio(): string
    {
        return $this->cropAspectRatio;
    }

    public function isMultiple(): bool
    {
        return $this->evaluate($this->isMultiple ?? false);
    }

    // ===================================================================
    // CORE: Все обращения к state нормализуем — ВСЕГДА возвращаем array.
    // Это предотвращает crash в BaseFileUpload::getState() → Arr::map()
    // ===================================================================

    /**
     * Получаем state всегда как массив.
     * Никогда НЕ вызываем parent::getState() — он делает Arr::map
     * и падает на строке.
     */
    public function getState(): mixed
    {
        return $this->normalizeStateToArray(
            $this->getRawStateFromLivewire()
        );
    }

    /**
     * Перехватываем getStateToDehydrate() — BaseFileUpload тоже его
     * оверрайдит и вызывает parent::getStateToDehydrate() → getState().
     * Мы гарантируем что getState() вернёт массив.
     */
    public function getStateToDehydrate(): array
    {
        $statePath = $this->getStatePath();
        if (!$statePath) {
            return [];
        }

        $state = $this->getState();

        return [$statePath => $state];
    }

    /**
     * Перехватываем dehydrateState — нормализуем state ПЕРЕД
     * передачей в parent.
     */
    public function dehydrateState(array &$state, bool $isChild = false): void
    {
        // Нормализуем текущее state в Livewire data
        $this->forceArrayInLivewireData();

        // Вызываем parent, который использует getState() и getStateToDehydrate()
        // Наши оверрайды гарантируют массив.
        parent::dehydrateState($state, $isChild);

        // После parent dehydration — принудительно нормализуем
        // результат в state array (на случай если dehydrateStateUsing
        // вернул строку для single file)
        $statePath = $this->getStatePath();
        if ($statePath) {
            $currentValue = data_get($state, $statePath);
            if (is_string($currentValue) && $currentValue !== '') {
                data_set($state, $statePath, [$currentValue]);
            } elseif (!is_array($currentValue) && $currentValue !== null) {
                data_set($state, $statePath, []);
            }
        }
    }

    /**
     * Override state() setter — нормализуем входящее значение.
     */
    public function state($state = null): static
    {
        if ($state !== null && !is_array($state)) {
            if (is_string($state) && $state !== '') {
                $state = [$state];
            } else {
                $state = [];
            }
        }

        return parent::state($state);
    }

    protected function setUp(): void
    {
        parent::setUp();

        // ПЕРЕЗАПИСЫВАЕМ afterStateHydrated из BaseFileUpload —
        // BaseFileUpload пытается проверять файлы на диске (getDisk()->exists()),
        // что нам не нужно, т.к. мы храним пути к public файлам.
        $this->afterStateHydrated(static function (CroppableFileUpload $component, $state): void {
            $component->forceArrayInLivewireData();

            $normalized = $component->normalizeStateToArray($state);
            $component->state($normalized);
        });

        // afterStateUpdated — нормализуем
        $this->afterStateUpdated(static function (CroppableFileUpload $component, $state): void {
            if (!is_array($state)) {
                $component->state(is_string($state) && $state !== '' ? [$state] : []);
            }
        });

        // beforeStateDehydrated — нормализуем перед дегидратацией
        $this->beforeStateDehydrated(static function (CroppableFileUpload $component): void {
            $component->forceArrayInLivewireData();
        });

        // КРИТИЧНО: Override dehydrateStateUsing из BaseFileUpload.
        // Родительский callback возвращает STRING для single file,
        // что ломает всё при следующем цикле.
        // Мы ВСЕГДА возвращаем массив.
        $this->dehydrateStateUsing(static function (CroppableFileUpload $component, $state) {
            if (is_string($state)) {
                return ($state !== '') ? [$state] : [];
            }
            if (is_array($state)) {
                return array_values(array_filter($state, fn($item) => is_string($item) && $item !== ''));
            }
            return [];
        });

        // Не используем Filament's file upload system
        $this->saveUploadedFileUsing(fn(CroppableFileUpload $component, $file) => $file);
        $this->getUploadedFileUsing(fn(CroppableFileUpload $component, string $file) => $file);
        $this->deleteUploadedFileUsing(function (CroppableFileUpload $component, string $file) {
            $path = public_path($file);
            if (file_exists($path)) {
                @unlink($path);
            }
        });

        // Отключаем проверку файлов на диске — у нас custom upload
        $this->fetchFileInformation(false);
    }

    /**
     * Не используем стандартный upload Filament.
     */
    public function saveUploadedFiles(): void
    {
    }

    public function deleteUploadedFiles(): void
    {
    }

    public function getUploadedFileUrls(): array
    {
        $state = $this->getState();
        return is_array($state) ? array_values($state) : [];
    }

    /**
     * Override callAfterStateUpdatedHook — BaseFileUpload вызывает
     * getState() в этом методе, перехватываем для безопасности.
     */
    protected function callAfterStateUpdatedHook(\Closure $hook): void
    {
        $state = $this->getState();
        $oldState = $this->getOldState();

        if (!is_array($state)) {
            $state = [];
        }
        if (!is_array($oldState)) {
            $oldState = [];
        }

        $this->evaluate($hook, [
            'state' => $this->isMultiple() ? $state : ($state[0] ?? null),
            'old' => $this->isMultiple() ? $oldState : ($oldState[0] ?? null),
        ]);
    }

    // ===================================================================
    // HELPERS
    // ===================================================================

    /**
     * Прямое чтение state из Livewire data по statePath.
     */
    protected function getRawStateFromLivewire(): mixed
    {
        try {
            $livewire = $this->getLivewire();
            if (!$livewire) {
                return null;
            }

            $statePath = $this->getStatePath();
            if ($statePath) {
                return data_get($livewire, $statePath);
            }

            // Fallback: прямое обращение через getName
            $fieldName = $this->getName();
            if (isset($livewire->data[$fieldName])) {
                return $livewire->data[$fieldName];
            }
        } catch (\Exception $e) {
            // Не падаем
        }

        return null;
    }

    /**
     * Нормализует любое значение в массив строк.
     */
    protected function normalizeStateToArray(mixed $value): array
    {
        if ($value === null || $value === '' || $value === false) {
            return [];
        }

        if (is_string($value)) {
            return [$value];
        }

        if (is_array($value)) {
            return array_values(array_filter($value, function ($item) {
                return is_string($item) && $item !== '';
            }));
        }

        return [];
    }

    /**
     * Принудительно нормализует state в Livewire data → array.
     */
    protected function forceArrayInLivewireData(): void
    {
        try {
            $livewire = $this->getLivewire();
            if (!$livewire) {
                return;
            }

            $statePath = $this->getStatePath();
            if ($statePath) {
                $current = data_get($livewire, $statePath);
                if ($current !== null && !is_array($current)) {
                    $normalized = $this->normalizeStateToArray($current);
                    data_set($livewire, $statePath, $normalized);
                }
            }

            // Также нормализуем через getName (fallback)
            $fieldName = $this->getName();
            if (isset($livewire->data[$fieldName]) && !is_array($livewire->data[$fieldName])) {
                $livewire->data[$fieldName] = $this->normalizeStateToArray($livewire->data[$fieldName]);
            }
        } catch (\Exception $e) {
            // Не падаем
        }
    }
}
