<?php

namespace App\Filament\Resources\ReviewResource\Pages;

use App\Filament\Resources\ReviewResource;
use Filament\Actions;
use Filament\Resources\Pages\CreateRecord;

class CreateReview extends CreateRecord
{
    protected static string $resource = ReviewResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Автоматически генерируем slug из name, если он не заполнен
        if (empty($data['slug']) && !empty($data['name'])) {
            $data['slug'] = \Str::slug($data['name']);
        }
        
        // Убеждаемся, что type установлен
        if (empty($data['type'])) {
            $data['type'] = 'feedback';
        }
        
        // Убеждаемся, что status установлен
        if (!isset($data['status'])) {
            $data['status'] = true;
        }
        
        // Убеждаемся, что text не null
        if (!isset($data['text']) || $data['text'] === null) {
            $data['text'] = '';
        }
        
        return $data;
    }
}
