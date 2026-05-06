<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Проверяет корректность реализации «Хитов» без обращения к БД.
 * Тест инспектирует файлы кода — быстро, без миграций.
 */
class HitsFeatureTest extends TestCase
{
    // ── Миграции ─────────────────────────────────────────────────────────────

    public function test_hits_migration_exists(): void
    {
        $this->assertNotEmpty(
            glob(database_path('migrations/*_add_hits_to_products_table.php')),
            'Миграция add_hits_to_products_table должна существовать'
        );
    }

    public function test_page_views_migration_exists(): void
    {
        $this->assertNotEmpty(
            glob(database_path('migrations/*_create_product_page_views_table.php')),
            'Миграция create_product_page_views_table должна существовать'
        );
    }

    // ── OldProduct модель ────────────────────────────────────────────────────

    public function test_model_has_hits_fields_in_fillable(): void
    {
        $src = file_get_contents(app_path('Models/OldProduct.php'));

        foreach (['views_total', 'views_6m', 'is_hit'] as $field) {
            $this->assertStringContainsString(
                "'{$field}'",
                $src,
                "OldProduct должна иметь '{$field}' в \$fillable"
            );
        }
    }

    public function test_model_has_hits_fields_in_casts(): void
    {
        $src = file_get_contents(app_path('Models/OldProduct.php'));

        $this->assertStringContainsString("'views_total'    => 'integer'", $src);
        $this->assertStringContainsString("'views_6m'       => 'integer'", $src);
        $this->assertStringContainsString("'is_hit'         => 'boolean'", $src);
    }

    public function test_model_has_scope_hits(): void
    {
        $src = file_get_contents(app_path('Models/OldProduct.php'));

        $this->assertStringContainsString(
            'function scopeHits(',
            $src,
            'OldProduct должна содержать метод scopeHits'
        );
    }

    public function test_scope_hits_filters_sold_and_booked(): void
    {
        $src = file_get_contents(app_path('Models/OldProduct.php'));

        $this->assertStringContainsString(
            'whereNotIn(\'availability\', [5, 9])',
            $src,
            'scopeHits должен исключать proданные (5) и забронированные (9)'
        );
    }

    // ── ProductViewTracker ───────────────────────────────────────────────────

    public function test_tracker_class_exists(): void
    {
        $this->assertFileExists(
            app_path('Services/ProductViewTracker.php'),
            'ProductViewTracker.php должен существовать'
        );
    }

    public function test_tracker_has_record_method(): void
    {
        $src = file_get_contents(app_path('Services/ProductViewTracker.php'));

        $this->assertStringContainsString(
            'public function record(int $productId)',
            $src,
            'ProductViewTracker должен иметь метод record(int $productId)'
        );
    }

    public function test_tracker_guards_missing_tables(): void
    {
        $src = file_get_contents(app_path('Services/ProductViewTracker.php'));

        $this->assertStringContainsString(
            'hasTable(\'product_page_views\')',
            $src,
            'ProductViewTracker должен проверять наличие таблицы product_page_views'
        );
        $this->assertStringContainsString(
            'hasColumn(\'products\', \'views_total\')',
            $src,
            'ProductViewTracker должен проверять наличие колонки views_total'
        );
    }

    public function test_tracker_wrapped_in_try_catch(): void
    {
        $src = file_get_contents(app_path('Services/ProductViewTracker.php'));

        $this->assertStringContainsString(
            'try {',
            $src,
            'ProductViewTracker::record должен быть завёрнут в try-catch'
        );
        $this->assertStringContainsString(
            'catch (\Throwable',
            $src,
            'ProductViewTracker должен ловить \Throwable'
        );
    }

    public function test_tracker_increments_views_total(): void
    {
        $src = file_get_contents(app_path('Services/ProductViewTracker.php'));

        $this->assertStringContainsString(
            "increment('views_total')",
            $src,
            'ProductViewTracker должен делать increment("views_total")'
        );
    }

    // ── RecalculateProductViews6m ─────────────────────────────────────────────

    public function test_recalculate_command_exists(): void
    {
        $this->assertFileExists(
            app_path('Console/Commands/RecalculateProductViews6m.php'),
            'Команда RecalculateProductViews6m должна существовать'
        );
    }

    public function test_recalculate_command_signature(): void
    {
        $src = file_get_contents(app_path('Console/Commands/RecalculateProductViews6m.php'));

        // Сигнатура может быть многострочной, проверяем только имя команды
        $this->assertStringContainsString(
            'products:recalculate-views-6m',
            $src,
            'Команда должна иметь сигнатуру products:recalculate-views-6m'
        );
    }

    public function test_recalculate_command_has_dry_run(): void
    {
        $src = file_get_contents(app_path('Console/Commands/RecalculateProductViews6m.php'));

        $this->assertStringContainsString(
            '--dry-run',
            $src,
            'Команда должна поддерживать флаг --dry-run'
        );
    }

    // ── Контроллеры ──────────────────────────────────────────────────────────

    public function test_product_controller_uses_tracker(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/ProductController.php'));

        $this->assertStringContainsString(
            'ProductViewTracker',
            $src,
            'ProductController должен использовать ProductViewTracker'
        );
        $this->assertStringContainsString(
            '->record(',
            $src,
            'ProductController должен вызывать ->record() для записи просмотра'
        );
    }

    public function test_home_controller_passes_hit_products(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/HomeController.php'));

        $this->assertStringContainsString(
            'hitProducts',
            $src,
            'HomeController должен передавать hitProducts в view'
        );
        $this->assertStringContainsString(
            '->hits()',
            $src,
            'HomeController должен вызывать scopeHits через ->hits()'
        );
    }

    // ── Шаблоны ───────────────────────────────────────────────────────────────

    public function test_hit_product_partial_exists(): void
    {
        $this->assertFileExists(
            resource_path('views/home/partials/hit-product.blade.php'),
            'Паршал hit-product.blade.php должен существовать'
        );
    }

    public function test_hit_product_partial_contains_hit_label(): void
    {
        $src = file_get_contents(resource_path('views/home/partials/hit-product.blade.php'));

        $this->assertStringContainsString(
            'Хит',
            $src,
            'Паршал хита должен содержать текст «Хит»'
        );
    }

    public function test_home_view_renders_hits_section(): void
    {
        $src = file_get_contents(resource_path('views/home/index.blade.php'));

        $this->assertStringContainsString(
            '$hitProducts',
            $src,
            'home/index.blade.php должна использовать $hitProducts'
        );
        $this->assertStringContainsString(
            'hit-product',
            $src,
            'home/index.blade.php должна включать паршал hit-product'
        );
    }

    public function test_product_card_has_hit_badge(): void
    {
        $src = file_get_contents(resource_path('views/catalog/partials/product-card.blade.php'));

        $this->assertStringContainsString(
            'is_hit',
            $src,
            'product-card.blade.php должна проверять is_hit'
        );
        $this->assertStringContainsString(
            'Хит',
            $src,
            'product-card.blade.php должна отображать бейдж «Хит»'
        );
    }

    // ── Filament ──────────────────────────────────────────────────────────────

    public function test_filament_resource_has_is_hit_toggle(): void
    {
        $src = file_get_contents(app_path('Filament/Resources/OldProductResource.php'));

        $this->assertStringContainsString(
            "make('is_hit')",
            $src,
            'OldProductResource должен иметь поле is_hit'
        );
    }

    public function test_filament_resource_has_views_columns(): void
    {
        $src = file_get_contents(app_path('Filament/Resources/OldProductResource.php'));

        $this->assertStringContainsString("make('views_total')", $src);
        $this->assertStringContainsString("make('views_6m')", $src);
    }

    // ── Крон ─────────────────────────────────────────────────────────────────

    public function test_cron_schedule_has_recalculate_command(): void
    {
        $src = file_get_contents(base_path('routes/console.php'));

        $this->assertStringContainsString(
            'products:recalculate-views-6m',
            $src,
            'routes/console.php должен планировать команду products:recalculate-views-6m'
        );
    }
}
