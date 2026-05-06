<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\OldProduct;
use Illuminate\Support\Facades\DB;

class RestoreBookingFromDump extends Command
{
    protected $signature = 'booking:restore-from-dump {dump_file : Path to SQL dump file}';
    
    protected $description = 'Восстанавливает booked_by для товаров из дампа БД';

    public function handle()
    {
        $dumpFile = $this->argument('dump_file');
        
        if (!file_exists($dumpFile)) {
            $this->error("Файл дампа не найден: {$dumpFile}");
            return Command::FAILURE;
        }

        $this->info('=== Восстановление booked_by из дампа ===');
        $this->newLine();
        $this->info("Чтение дампа: {$dumpFile}");
        $this->warn('⚠️  Эта команда обновит booked_by для всех товаров из дампа');
        
        if (!$this->confirm('Продолжить?', true)) {
            $this->info('Отменено');
            return Command::SUCCESS;
        }

        $isGzipped = pathinfo($dumpFile, PATHINFO_EXTENSION) === 'gz';
        
        $this->newLine();
        $this->info('Извлечение данных из дампа...');
        
        if ($isGzipped) {
            $handle = gzopen($dumpFile, 'r');
            if (!$handle) {
                $this->error("Не удалось открыть сжатый файл");
                return Command::FAILURE;
            }
            
            $content = '';
            while (!gzeof($handle)) {
                $content .= gzread($handle, 8192);
            }
            gzclose($handle);
        } else {
            $content = file_get_contents($dumpFile);
        }

        $this->info('Поиск структуры таблицы products...');
        
        preg_match('/CREATE TABLE `products`[^;]+`booked_by`[^,)]+/', $content, $tableMatch);
        
        $bookedByPosition = null;
        if (preg_match('/CREATE TABLE `products`.*?\((.*?)\)/s', $content, $tableDef)) {
            $fields = preg_split('/,\s*(?=\w+)/', $tableDef[1]);
            foreach ($fields as $idx => $field) {
                if (preg_match('/`booked_by`/', $field)) {
                    $bookedByPosition = $idx;
                    $this->info("Найдено поле booked_by на позиции: {$bookedByPosition}");
                    break;
                }
            }
        }
        
        $this->info('Поиск INSERT для таблицы products...');
        
        preg_match_all('/INSERT INTO `products`[^;]*VALUES\s*([^;]+);/s', $content, $matches);
        
        if (empty($matches[1])) {
            $this->error('Не найдено INSERT для таблицы products');
            return Command::FAILURE;
        }

        $this->info('Парсинг данных...');
        
        $bookingData = [];
        $totalRows = 0;
        $debugRows = [];

        foreach ($matches[1] as $valuesBlock) {
            $rows = $this->parseInsertValues($valuesBlock, $bookedByPosition);
            $totalRows += count($rows);
            
            foreach ($rows as $row) {
                if (isset($row['id']) && isset($row['booked_by']) && $row['booked_by'] !== null && $row['booked_by'] > 0) {
                    $bookingData[$row['id']] = $row['booked_by'];
                }
                
                if (count($debugRows) < 3 && isset($row['id'])) {
                    $debugRows[] = $row;
                }
            }
        }

        if (empty($bookingData)) {
            $this->error('Не удалось извлечь booked_by из дампа');
            $this->info("Всего строк обработано: {$totalRows}");
            
            if (!empty($debugRows)) {
                $this->newLine();
                $this->warn('Примеры распарсенных строк (первые 3):');
                foreach ($debugRows as $idx => $row) {
                    $this->line("  Строка " . ($idx + 1) . ": ID={$row['id']}, booked_by=" . ($row['booked_by'] ?? 'NULL') . ", полей=" . (isset($row['field_count']) ? $row['field_count'] : '?'));
                }
            }
            
            $this->newLine();
            $this->info('Попытка альтернативного метода парсинга...');
            
            $bookingData = $this->parseAlternative($content);
            
            if (empty($bookingData)) {
                return Command::FAILURE;
            }
        }

        $this->info("Найдено товаров с booked_by: " . count($bookingData));
        $this->newLine();

        DB::connection('production')->beginTransaction();

        try {
            $updated = 0;
            $notFound = 0;
            $same = 0;

            $this->info('Обновление booked_by в базе данных...');
            $bar = $this->output->createProgressBar(count($bookingData));
            $bar->start();

            foreach ($bookingData as $productId => $bookedBy) {
                $product = OldProduct::find($productId);
                
                if (!$product) {
                    $notFound++;
                    $bar->advance();
                    continue;
                }

                if ($product->booked_by == $bookedBy) {
                    $same++;
                    $bar->advance();
                    continue;
                }

                $product->booked_by = $bookedBy;
                $product->save();
                $updated++;
                $bar->advance();
            }

            $bar->finish();
            $this->newLine();
            $this->newLine();

            DB::connection('production')->commit();

            $this->info('=== Итоги ===');
            $this->info("Обновлено: {$updated}");
            $this->info("Без изменений: {$same}");
            $this->info("Товары не найдены: {$notFound}");
            $this->newLine();
            $this->info('✅ Восстановление booked_by завершено!');
            $this->newLine();
            $this->info('Теперь запусти: php artisan booking-managers:sync');
            $this->info('Это создаст правильные записи в booking_managers с именами');

        } catch (\Exception $e) {
            DB::connection('production')->rollBack();
            $this->error('❌ Ошибка: ' . $e->getMessage());
            $this->error('Trace: ' . $e->getTraceAsString());
            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function parseInsertValues($valuesBlock, $bookedByPosition = null)
    {
        $rows = [];
        $currentRow = '';
        $depth = 0;
        $inString = false;
        $stringChar = null;
        $escapeNext = false;

        for ($i = 0; $i < strlen($valuesBlock); $i++) {
            $char = $valuesBlock[$i];
            
            if ($escapeNext) {
                $currentRow .= $char;
                $escapeNext = false;
                continue;
            }
            
            if ($char === '\\') {
                $escapeNext = true;
                $currentRow .= $char;
                continue;
            }
            
            if (!$inString && ($char === '"' || $char === "'")) {
                $inString = true;
                $stringChar = $char;
                $currentRow .= $char;
                continue;
            }
            
            if ($inString && $char === $stringChar) {
                $inString = false;
                $stringChar = null;
                $currentRow .= $char;
                continue;
            }
            
            if (!$inString) {
                if ($char === '(') {
                    $depth++;
                    if ($depth === 1) {
                        $currentRow = '';
                        continue;
                    }
                } elseif ($char === ')') {
                    $depth--;
                    if ($depth === 0) {
                        $row = $this->parseRow($currentRow, $bookedByPosition);
                        if ($row) {
                            $rows[] = $row;
                        }
                        $currentRow = '';
                        continue;
                    }
                }
            }
            
            $currentRow .= $char;
        }

        return $rows;
    }

    private function parseRow($rowString, $bookedByPosition = null)
    {
        $fields = [];
        $currentField = '';
        $depth = 0;
        $inString = false;
        $stringChar = null;
        $escapeNext = false;

        for ($i = 0; $i < strlen($rowString); $i++) {
            $char = $rowString[$i];
            
            if ($escapeNext) {
                $currentField .= $char;
                $escapeNext = false;
                continue;
            }
            
            if ($char === '\\') {
                $escapeNext = true;
                $currentField .= $char;
                continue;
            }
            
            if (!$inString && ($char === '"' || $char === "'")) {
                $inString = true;
                $stringChar = $char;
                $currentField .= $char;
                continue;
            }
            
            if ($inString && $char === $stringChar) {
                $inString = false;
                $stringChar = null;
                $currentField .= $char;
                continue;
            }
            
            if (!$inString) {
                if ($char === '(') {
                    $depth++;
                    $currentField .= $char;
                } elseif ($char === ')') {
                    $depth--;
                    $currentField .= $char;
                } elseif ($char === ',' && $depth === 0) {
                    $fields[] = trim($currentField);
                    $currentField = '';
                    continue;
                }
            }
            
            $currentField .= $char;
        }
        
        if ($currentField !== '') {
            $fields[] = trim($currentField);
        }

        $fieldCount = count($fields);
        
        if ($fieldCount < 15) {
            return null;
        }

        $id = $this->parseField($fields[0]);
        
        if (!$id || !is_numeric($id)) {
            return null;
        }

        $bookedBy = null;
        
        if ($bookedByPosition !== null && isset($fields[$bookedByPosition])) {
            $bookedBy = $this->parseField($fields[$bookedByPosition]);
        } else {
            if ($fieldCount >= 31) {
                $bookedBy = $this->parseField($fields[19] ?? null);
            } elseif ($fieldCount >= 20) {
                $bookedBy = $this->parseField($fields[19] ?? null);
            } elseif ($fieldCount >= 19) {
                $bookedBy = $this->parseField($fields[18] ?? null);
            } elseif ($fieldCount >= 18) {
                $bookedBy = $this->parseField($fields[17] ?? null);
            }
        }

        return [
            'id' => (int)$id,
            'booked_by' => $bookedBy && $bookedBy !== 'NULL' && is_numeric($bookedBy) ? (int)$bookedBy : null,
            'field_count' => $fieldCount
        ];
    }

    private function parseAlternative($content)
    {
        $this->info('Использование альтернативного метода парсинга через регулярные выражения...');
        
        $bookingData = [];
        
        preg_match_all('/INSERT INTO `products`[^;]*VALUES\s*([^;]+);/s', $content, $matches);
        
        if (empty($matches[1])) {
            return $bookingData;
        }
        
        $this->info('Обработка ' . count($matches[1]) . ' блоков INSERT...');
        
        foreach ($matches[1] as $valuesBlock) {
            preg_match_all('/\((\d+),([^)]+)\)/', $valuesBlock, $rowMatches, PREG_SET_ORDER);
            
            foreach ($rowMatches as $match) {
                $productId = $match[1];
                $valuesString = $match[2];
                
                $values = [];
                $current = '';
                $inQuotes = false;
                $quoteChar = null;
                
                for ($i = 0; $i < strlen($valuesString); $i++) {
                    $char = $valuesString[$i];
                    
                    if (!$inQuotes && ($char === "'" || $char === '"')) {
                        $inQuotes = true;
                        $quoteChar = $char;
                        $current .= $char;
                    } elseif ($inQuotes && $char === $quoteChar && ($i === 0 || $valuesString[$i-1] !== '\\')) {
                        $inQuotes = false;
                        $quoteChar = null;
                        $current .= $char;
                    } elseif (!$inQuotes && $char === ',') {
                        $values[] = trim($current);
                        $current = '';
                    } else {
                        $current .= $char;
                    }
                }
                
                if ($current !== '') {
                    $values[] = trim($current);
                }
                
                if (count($values) >= 20) {
                    $bookedBy = trim($values[19], " '\"");
                    if ($bookedBy !== 'NULL' && $bookedBy !== '' && is_numeric($bookedBy)) {
                        $bookingData[$productId] = (int)$bookedBy;
                    }
                }
            }
        }
        
        $this->info('Извлечено через альтернативный метод: ' . count($bookingData));
        
        return $bookingData;
    }

    private function parseField($field)
    {
        if ($field === null || $field === 'NULL') {
            return null;
        }
        
        $field = trim($field);
        
        if (($field[0] === '"' && substr($field, -1) === '"') || 
            ($field[0] === "'" && substr($field, -1) === "'")) {
            return substr($field, 1, -1);
        }
        
        return $field;
    }
}
