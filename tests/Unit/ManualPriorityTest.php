<?php

namespace Tests\Unit;

use Tests\TestCase;

class ManualPriorityTest extends TestCase
{
    /**
     * EditOldProduct::afterSave must NOT contain code that resets
     * manual_priority of other products to null.
     *
     * Root cause: when saving product A with manual_priority=1,
     * the old code ran UPDATE ... SET manual_priority=NULL WHERE id!=A
     * AND manual_priority=1 — wiping priorities off hundreds of products.
     */
    public function test_edit_old_product_does_not_reset_other_products_manual_priority(): void
    {
        $contents = file_get_contents(
            app_path('Filament/Resources/OldProductResource/Pages/EditOldProduct.php')
        );

        $this->assertStringNotContainsString(
            "->update(['manual_priority' => null])",
            $contents,
            'EditOldProduct must NOT nullify manual_priority of other products'
        );
    }

    /**
     * CreateOldProduct::afterCreate must NOT contain code that resets
     * manual_priority of other products to null.
     */
    public function test_create_old_product_does_not_reset_other_products_manual_priority(): void
    {
        $contents = file_get_contents(
            app_path('Filament/Resources/OldProductResource/Pages/CreateOldProduct.php')
        );

        $this->assertStringNotContainsString(
            "->update(['manual_priority' => null])",
            $contents,
            'CreateOldProduct must NOT nullify manual_priority of other products'
        );
    }

    /**
     * ProductPriorityObserver must not touch manual_priority at all.
     */
    public function test_observer_does_not_touch_manual_priority(): void
    {
        $contents = file_get_contents(
            app_path('Observers/ProductPriorityObserver.php')
        );

        $this->assertStringNotContainsString(
            'manual_priority',
            $contents,
            'ProductPriorityObserver must NOT reference manual_priority'
        );
    }

    /**
     * No Artisan command should modify manual_priority.
     */
    public function test_no_artisan_commands_touch_manual_priority(): void
    {
        $files = glob(app_path('Console/Commands/*.php'));

        foreach ($files as $file) {
            $contents = file_get_contents($file);
            $this->assertStringNotContainsString(
                'manual_priority',
                $contents,
                basename($file) . ' must NOT reference manual_priority'
            );
        }
    }

    /**
     * CatalogController must sort by manual_priority so manually
     * prioritised products appear first.
     */
    public function test_catalog_sorts_by_manual_priority(): void
    {
        $contents = file_get_contents(
            app_path('Http/Controllers/CatalogController.php')
        );

        $this->assertStringContainsString(
            'CASE WHEN products.manual_priority IS NOT NULL THEN 0 ELSE 1 END',
            $contents,
            'CatalogController must prioritise products with manual_priority'
        );

        $this->assertStringContainsString(
            "orderBy('products.manual_priority', 'desc')",
            $contents,
            'CatalogController must order by manual_priority DESC'
        );
    }

    /**
     * OldProduct model must include manual_priority in $fillable.
     */
    public function test_model_has_manual_priority_fillable(): void
    {
        $contents = file_get_contents(app_path('Models/OldProduct.php'));

        $this->assertStringContainsString(
            "'manual_priority'",
            $contents,
            'OldProduct must have manual_priority in $fillable'
        );
    }

    /**
     * Nowhere in the entire codebase should manual_priority be set to null
     * via a bulk UPDATE (the exact pattern that caused the bug).
     */
    public function test_no_bulk_nullification_of_manual_priority_anywhere(): void
    {
        $pattern = "update(['manual_priority' => null])";

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(
                app_path(),
                \FilesystemIterator::SKIP_DOTS
            )
        );

        foreach ($iterator as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());
            $relative = str_replace(base_path() . '/', '', $file->getPathname());

            $this->assertStringNotContainsString(
                $pattern,
                $contents,
                "{$relative} must NOT contain bulk nullification of manual_priority"
            );
        }
    }
}
