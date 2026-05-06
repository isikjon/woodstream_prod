<?php

namespace App\Filament\Pages;

use App\Models\OldProduct;
use Filament\Pages\Page;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

class ExportProducts extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';
    protected static ?string $navigationLabel = 'Экспорт товаров';
    protected static ?string $title = 'Экспорт товаров';
    protected static ?string $navigationGroup = 'Инструменты';
    protected static ?int $navigationSort = 100;
    protected static string $view = 'filament.pages.export-products';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'availability' => null,
            'date_from' => null,
            'date_to' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('availability')
                    ->label('Статус наличия')
                    ->options([
                        '' => 'Все товары',
                        '7' => 'В наличии',
                        '5' => 'Продан',
                        '10' => 'Скоро в продаже',
                        '8' => 'Под заказ',
                        '9' => 'Забронировано',
                        '11' => 'Под реставрацию',
                    ])
                    ->default('')
                    ->native(false),
                DatePicker::make('date_from')
                    ->label(fn () => ($this->data['availability'] ?? '') == '5' ? 'Дата продажи от' : 'Дата создания от')
                    ->native(false),
                DatePicker::make('date_to')
                    ->label(fn () => ($this->data['availability'] ?? '') == '5' ? 'Дата продажи до' : 'Дата создания до')
                    ->native(false),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function export(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $availability = $this->data['availability'] ?? null;
        $dateFrom = $this->data['date_from'] ?? null;
        $dateTo = $this->data['date_to'] ?? null;

        $query = OldProduct::query();

        if ($availability !== null && $availability !== '') {
            $query->where('availability', (int) $availability);
            
            // Для проданных товаров фильтруем по updated_at (когда был помечен как продан)
            // Для остальных - по created_at (дата создания)
            $dateField = ((int) $availability === 5) ? 'updated_at' : 'created_at';
        } else {
            $dateField = 'created_at';
        }

        if ($dateFrom) {
            $query->whereDate($dateField, '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate($dateField, '<=', $dateTo);
        }

        $query->orderBy($dateField, 'desc');

        $products = $query->with('city:id,name')->get(['id', 'name', 'model', 'price', 'availability', 'city_id', 'created_at', 'updated_at']);

        $filename = 'products_export_' . date('Y-m-d_H-i-s') . '.xlsx';
        $tempPath = storage_path('app/temp/' . $filename);
        
        if (!is_dir(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $this->generateXlsx($products, $tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function generateXlsx($products, string $filePath): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Товары');

        $sheet->getColumnDimension('A')->setWidth(85);
        $sheet->getColumnDimension('B')->setWidth(30);
        $sheet->getColumnDimension('C')->setWidth(15);
        $sheet->getColumnDimension('D')->setWidth(18);
        $sheet->getColumnDimension('E')->setWidth(20);
        $sheet->getColumnDimension('F')->setWidth(24);

        $availability = $this->data['availability'] ?? null;
        $dateLabel = ($availability == 5) ? 'Дата продажи' : 'Дата создания';
        $headers = ['Название товара', 'Артикул', 'Цена (₽)', 'Статус', 'Город наличия', $dateLabel];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '2563EB'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ];
        $sheet->getStyle('A1:F1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(25);

        $sheet->freezePane('A2');

        $statusLabels = [
            7 => 'В наличии',
            5 => 'Продан',
            10 => 'Скоро в продаже',
            8 => 'Под заказ',
            9 => 'Забронировано',
            11 => 'Под реставрацию',
        ];

        $row = 2;
        foreach ($products as $product) {
            $status = $statusLabels[$product->availability] ?? 'Неизвестно';
            // Для проданных товаров показываем updated_at, для остальных - created_at
            $dateValue = ($product->availability == 5 && $product->updated_at) 
                ? $product->updated_at->format('d.m.Y H:i') 
                : ($product->created_at ? $product->created_at->format('d.m.Y H:i') : '');
            $price = $product->price ? number_format($product->price, 0, ',', ' ') : '0';

            $city = $product->city ? $product->city->name : '';

            $sheet->setCellValue('A' . $row, $product->name ?? '');
            $sheet->setCellValue('B' . $row, $product->model ?? '');
            $sheet->setCellValue('C' . $row, $price);
            $sheet->setCellValue('D' . $row, $status);
            $sheet->setCellValue('E' . $row, $city);
            $sheet->setCellValue('F' . $row, $dateValue);

            if ($row % 2 === 0) {
                $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F3F4F6'],
                    ],
                ]);
            }

            $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                ],
                'font' => ['size' => 11],
            ]);

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getProductsCount(): int
    {
        $availability = $this->data['availability'] ?? null;
        $dateFrom = $this->data['date_from'] ?? null;
        $dateTo = $this->data['date_to'] ?? null;

        $query = OldProduct::query();

        if ($availability !== null && $availability !== '') {
            $query->where('availability', (int) $availability);
            
            // Для проданных товаров фильтруем по updated_at (когда был помечен как продан)
            // Для остальных - по created_at (дата создания)
            $dateField = ((int) $availability === 5) ? 'updated_at' : 'created_at';
        } else {
            $dateField = 'created_at';
        }

        if ($dateFrom) {
            $query->whereDate($dateField, '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate($dateField, '<=', $dateTo);
        }

        return $query->count();
    }
}
