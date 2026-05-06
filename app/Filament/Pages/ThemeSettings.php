<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class ThemeSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';
    protected static ?string $navigationLabel = 'Оформление';
    protected static ?string $title = 'Настройка оформления';
    protected static ?string $slug = 'theme-settings';
    protected static ?int $navigationSort = 100;
    protected static ?string $navigationGroup = 'Настройки';
    protected static string $view = 'filament.pages.theme-settings';
}

