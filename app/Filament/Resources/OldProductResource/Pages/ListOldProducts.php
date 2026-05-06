<?php

namespace App\Filament\Resources\OldProductResource\Pages;

use App\Filament\Resources\OldProductResource;
use App\Models\OldProduct;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListOldProducts extends ListRecords
{
    protected static string $resource = OldProductResource::class;
    protected static string $view = 'filament.resources.old-product-resource.pages.list-old-products';

    protected $queryString = [
        'tableFilters',
        'tableSearch' => ['except' => ''],
        'tableSortColumn' => ['except' => ''],
        'tableSortDirection' => ['except' => ''],
    ];

    public function mount(): void
    {
        parent::mount();

        // Отключаем медленные HTTP HEAD проверки картинок в списке товаров
        // Это главная причина тормозов админки — каждый товар делал сетевой запрос
        OldProduct::$skipRemoteImageCheck = true;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }

    protected function applySearchToTableQuery(Builder $query): Builder
    {
        $search = $this->getTableSearch();
        
        if (!filled($search)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search) {
            $query->where('name', 'LIKE', '%' . $search . '%')
                ->orWhere('model', 'LIKE', '%' . $search . '%');
        });
    }
}
