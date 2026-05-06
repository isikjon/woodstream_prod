<?php

namespace App\Filament\Pages;

use App\Models\Request;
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

class ExportRequests extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-arrow-down';
    protected static ?string $navigationLabel = 'Экспорт заявок';
    protected static ?string $title = 'Экспорт заявок';
    protected static ?string $navigationGroup = 'Инструменты';
    protected static ?int $navigationSort = 101;
    protected static string $view = 'filament.pages.export-requests';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'status' => null,
            'date_from' => null,
            'date_to' => null,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('status')
                    ->label('Статус заявки')
                    ->options([
                        '' => 'Все заявки',
                        'new' => 'Новые',
                        'in_progress' => 'В работе',
                        'completed' => 'Завершённые',
                        'cancelled' => 'Отменённые',
                    ])
                    ->default('')
                    ->native(false),
                DatePicker::make('date_from')
                    ->label('Дата от')
                    ->native(false),
                DatePicker::make('date_to')
                    ->label('Дата до')
                    ->native(false),
            ])
            ->columns(3)
            ->statePath('data');
    }

    public function export(): \Symfony\Component\HttpFoundation\BinaryFileResponse
    {
        $status = $this->data['status'] ?? null;
        $dateFrom = $this->data['date_from'] ?? null;
        $dateTo = $this->data['date_to'] ?? null;

        $query = Request::query()
            ->with(['client', 'product', 'manager'])
            ->orderBy('created_at', 'desc');

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $requests = $query->get();

        $filename = 'requests_export_' . date('Y-m-d_H-i-s') . '.xlsx';
        $tempPath = storage_path('app/temp/' . $filename);
        
        if (!is_dir(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $this->generateXlsx($requests, $tempPath);

        return response()->download($tempPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    protected function generateXlsx($requests, string $filePath): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Заявки');

        $sheet->getColumnDimension('A')->setWidth(8);
        $sheet->getColumnDimension('B')->setWidth(25);
        $sheet->getColumnDimension('C')->setWidth(20);
        $sheet->getColumnDimension('D')->setWidth(50);
        $sheet->getColumnDimension('E')->setWidth(18);
        $sheet->getColumnDimension('F')->setWidth(15);
        $sheet->getColumnDimension('G')->setWidth(15);
        $sheet->getColumnDimension('H')->setWidth(20);
        $sheet->getColumnDimension('I')->setWidth(30);
        $sheet->getColumnDimension('J')->setWidth(20);

        $headers = ['№', 'Имя клиента', 'Телефон', 'Товар', 'Артикул', 'Цена (₽)', 'Статус', 'Менеджер', 'Описание заявки', 'Дата'];
        $sheet->fromArray($headers, null, 'A1');

        $headerStyle = [
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D97706'],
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
        $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $sheet->freezePane('A2');

        $statusLabels = [
            'new' => 'Новая',
            'in_progress' => 'В работе',
            'completed' => 'Завершена',
            'cancelled' => 'Отменена',
        ];

        $row = 2;
        foreach ($requests as $request) {
            $clientName = $request->client?->name ?? 'Не указано';
            $clientPhone = $request->client?->phone ?? 'Не указано';
            $productName = $request->product?->name ?? 'Не указан';
            $productModel = $request->product?->model ?? '';
            $productPrice = $request->product?->price ? number_format($request->product->price, 0, ',', ' ') : '0';
            $status = $statusLabels[$request->status] ?? $request->status;
            $managerName = $request->manager?->name ?? 'Не назначен';
            $createdAt = $request->created_at ? $request->created_at->format('d.m.Y H:i') : '';

            $sheet->setCellValue('A' . $row, $request->id);
            $sheet->setCellValue('B' . $row, $clientName);
            $sheet->setCellValue('C' . $row, $clientPhone);
            $sheet->setCellValue('D' . $row, $productName);
            $sheet->setCellValue('E' . $row, $productModel);
            $sheet->setCellValue('F' . $row, $productPrice);
            $sheet->setCellValue('G' . $row, $status);
            $sheet->setCellValue('H' . $row, $managerName);
            $sheet->setCellValue('I' . $row, $request->offer ?? '');
            $sheet->setCellValue('J' . $row, $createdAt);

            if ($row % 2 === 0) {
                $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF3C7'],
                    ],
                ]);
            }

            $sheet->getStyle('A' . $row . ':J' . $row)->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'E5E7EB'],
                    ],
                ],
                'font' => ['size' => 10],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ]);

            $sheet->getStyle('A' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('F' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $sheet->getStyle('G' . $row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $row++;
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($filePath);
    }

    protected function getHeaderActions(): array
    {
        return [];
    }

    public function getRequestsCount(): int
    {
        $status = $this->data['status'] ?? null;
        $dateFrom = $this->data['date_from'] ?? null;
        $dateTo = $this->data['date_to'] ?? null;

        $query = Request::query();

        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        return $query->count();
    }
}

