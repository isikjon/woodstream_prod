<?php

namespace App\Filament\Pages;

use App\Models\PriceSnapshot;
use App\Models\PriceSnapshotItem;
use App\Models\OldProduct;
use Filament\Pages\Page;
use Filament\Forms\Form;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use Symfony\Component\Process\Process;

class BulkPriceAdjust extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';
    protected static ?string $navigationLabel = 'Массовое изменение цен';
    protected static ?string $title = 'Массовое изменение цен';
    protected static ?string $navigationGroup = 'Инструменты';
    protected static ?int $navigationSort = 102;
    protected static string $view = 'filament.pages.bulk-price-adjust';

    public ?array $data = [];
    public array $preview = [];
    public ?int $affected = null;
    public ?int $selectedSnapshot = null;
    public array $recentSnapshots = [];
    public ?string $lastBackup = null;
    public ?string $backupError = null;
    public bool $showPreviewModal = false;

    public function mount(): void
    {
        $this->form->fill([
            'availability' => ['7', '9', '10'],
            'include_online' => true,
            'percent' => 10,
            'preview_limit' => 10,
            'update_special' => true,
        ]);
        $this->loadSnapshots();
    }

    public function backup(): void
    {
        $this->backupError = null;
        $config = config('database.connections.production');
        if (!$config) {
            $this->backupError = 'Нет подключения production';
            Notification::make()->title('Не удалось создать бэкап')->danger()->send();
            return;
        }

        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $db = $config['database'] ?? '';
        $user = $config['username'] ?? '';
        $pass = $config['password'] ?? '';

        $dir = storage_path('app/backups/woodstream');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filename = 'woodstream_' . now()->format('Y-m-d_H-i-s') . '.sql';
        $path = $dir . DIRECTORY_SEPARATOR . $filename;

        $cmd = sprintf(
            'mysqldump --single-transaction --quick --no-tablespaces -h %s -P %s -u %s %s > %s',
            escapeshellarg($host),
            escapeshellarg($port),
            escapeshellarg($user),
            escapeshellarg($db),
            escapeshellarg($path)
        );

        $process = Process::fromShellCommandline($cmd, null, ['MYSQL_PWD' => $pass], null, 60);
        $process->run();

        if ($process->isSuccessful()) {
            $this->lastBackup = $path;
            Notification::make()->title('Бэкап создан')->success()->send();
        } else {
            $this->backupError = trim($process->getErrorOutput() ?: $process->getOutput());
            Notification::make()->title('Ошибка бэкапа')->danger()->body($this->backupError)->send();
        }
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('availability')
                    ->label('Статусы')
                    ->multiple()
                    ->options([
                        '7' => 'В наличии',
                        '5' => 'Продан',
                        '10' => 'Скоро в продаже',
                        '8' => 'Под заказ',
                        '9' => 'Забронировано',
                        '11' => 'Под реставрацию',
                    ])
                    ->default(['7', '9', '10'])
                    ->required(),
                Toggle::make('include_online')
                    ->label('Только online')
                    ->default(true),
                TextInput::make('percent')
                    ->label('Процент')
                    ->numeric()
                    ->required()
                    ->step(0.1),
                Toggle::make('update_special')
                    ->label('Менять спец. цену')
                    ->default(true),
                TextInput::make('preview_limit')
                    ->label('Предпросмотр, шт.')
                    ->numeric()
                    ->default(10)
                    ->minValue(1)
                    ->maxValue(50),
            ])
            ->columns(1)
            ->statePath('data');
    }

    public function preview(): void
    {
        $filters = $this->filters();
        $query = $this->productQuery($filters);
        $this->affected = $query->count();
    }

    public function apply(): void
    {
        $filters = $this->filters();
        $factor = $this->factor();
        $updateSpecial = (bool) ($this->data['update_special'] ?? true);
        $maxPrice = 9999999.99;

        $query = $this->productQuery($filters);
        $affected = $query->count();
        if ($affected === 0) {
            return;
        }

        $snapshot = PriceSnapshot::create([
            'percent' => $this->data['percent'],
            'filters' => $filters,
            'include_online' => $filters['include_online'],
            'affected_count' => $affected,
            'status' => 'applied',
            'created_by' => auth()->id(),
        ]);

        DB::connection('production')->beginTransaction();

        OldProduct::query()
            ->select(['id', 'price', 'special'])
            ->whereIn('availability', $filters['availability'])
            ->when($filters['include_online'], fn($q) => $q->where('online', 1))
            ->chunkById(1000, function ($chunk) use ($snapshot) {
                $rows = $chunk->map(fn($p) => [
                    'snapshot_id' => $snapshot->id,
                    'product_id' => $p->id,
                    'price' => $p->price ?? 0,
                    'special' => $p->special,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all();
                PriceSnapshotItem::insert($rows);
            });

        $specialSql = $updateSpecial
            ? ", special = CASE WHEN special IS NULL OR special <= 0 THEN special ELSE LEAST(ROUND(special * ?, 0), ?) END"
            : "";

        $sql = "UPDATE products SET price = LEAST(ROUND(price * ?, 0), ?) {$specialSql} WHERE availability IN (" . implode(',', array_map('intval', $filters['availability'])) . ")";
        $bindings = [$factor, $maxPrice];
        if ($updateSpecial) {
            $bindings[] = $factor;
            $bindings[] = $maxPrice;
        }

        if ($filters['include_online']) {
            $sql .= " AND online = 1";
        }

        DB::connection('production')->update($sql, $bindings);
        DB::connection('production')->commit();

        $this->preview = [];
        $this->affected = $affected;
        $this->loadSnapshots();
    }

    public function rollback(): void
    {
        if (!$this->selectedSnapshot) {
            return;
        }

        $snapshot = PriceSnapshot::find($this->selectedSnapshot);
        if (!$snapshot || $snapshot->status !== 'applied') {
            return;
        }

        DB::connection('production')->beginTransaction();

        PriceSnapshotItem::where('snapshot_id', $snapshot->id)
            ->orderBy('id')
            ->chunkById(500, function ($items) {
                $maxPrice = 9999999.99;
                $ids = $items->pluck('product_id')->all();
                if (empty($ids)) {
                    return;
                }

                $casePrice = [];
                $caseSpecial = [];
                foreach ($items as $item) {
                    $price = min((float) $item->price, $maxPrice);
                    $special = is_null($item->special) ? null : min((float) $item->special, $maxPrice);
                    $casePrice[] = "WHEN {$item->product_id} THEN {$price}";
                    $specialVal = is_null($special) ? "NULL" : $special;
                    $caseSpecial[] = "WHEN {$item->product_id} THEN {$specialVal}";
                }

                $sql = "UPDATE products SET price = CASE id " . implode(' ', $casePrice) . " END, special = CASE id " . implode(' ', $caseSpecial) . " END WHERE id IN (" . implode(',', $ids) . ")";
                DB::connection('production')->statement($sql);
            });

        $snapshot->update(['status' => 'rolled_back']);
        DB::connection('production')->commit();

        $this->loadSnapshots();
    }

    protected function filters(): array
    {
        $availability = $this->data['availability'] ?? [];
        $availability = array_values(array_filter($availability, fn($v) => $v !== '' && $v !== null));
        return [
            'availability' => $availability,
            'include_online' => (bool) ($this->data['include_online'] ?? false),
        ];
    }

    protected function factor(): float
    {
        return 1 + ((float) ($this->data['percent'] ?? 0)) / 100;
    }

    protected function productQuery(array $filters)
    {
        return OldProduct::query()
            ->select(['id', 'price', 'special', 'availability', 'online'])
            ->whereIn('availability', $filters['availability'])
            ->when($filters['include_online'], fn($q) => $q->where('online', 1));
    }

    protected function loadSnapshots(): void
    {
        $this->recentSnapshots = PriceSnapshot::orderByDesc('id')
            ->limit(5)
            ->get(['id', 'percent', 'affected_count', 'status', 'created_at'])
            ->toArray();
    }
}

