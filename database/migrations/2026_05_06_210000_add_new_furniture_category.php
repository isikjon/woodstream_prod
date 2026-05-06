<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'production';

    public function up(): void
    {
        if (!Schema::connection($this->connection)->hasTable('categories')) {
            return;
        }

        $slug = 'novaya-mebel';
        $iconPath = 'images/content/category_new-furniture.png';

        $discountCategory = DB::connection($this->connection)
            ->table('categories')
            ->where('slug', 'skidki')
            ->first();
        $parentId = $discountCategory->parent_id ?? null;
        $targetOrder = (int) (($discountCategory->order ?? 2) + 1);

        $existing = DB::connection($this->connection)
            ->table('categories')
            ->where('slug', $slug)
            ->first();

        if (!$existing) {
            DB::connection($this->connection)
                ->table('categories')
                ->where('id', '!=', $discountCategory->id ?? 0)
                ->when($parentId !== null, fn ($query) => $query->where('parent_id', $parentId))
                ->where('order', '>=', $targetOrder)
                ->increment('order');

            DB::connection($this->connection)->table('categories')->insert([
                'parent_id' => $parentId,
                'name' => 'Новая мебель',
                'status' => 1,
                'slug' => $slug,
                'old_url' => null,
                'description' => null,
                'created_at' => now(),
                'updated_at' => now(),
                'order' => $targetOrder,
                'ico' => $iconPath,
                'meta_description' => null,
                'meta_title' => 'Новая мебель',
            ]);

            return;
        }

        DB::connection($this->connection)->table('categories')->where('id', $existing->id)->update([
            'parent_id' => $parentId,
            'name' => 'Новая мебель',
            'status' => 1,
            'order' => $targetOrder,
            'ico' => $iconPath,
            'meta_title' => 'Новая мебель',
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (!Schema::connection($this->connection)->hasTable('categories')) {
            return;
        }

        $slug = 'novaya-mebel';
        $existing = DB::connection($this->connection)
            ->table('categories')
            ->where('slug', $slug)
            ->first();

        if (!$existing) {
            return;
        }

        $parentId = $existing->parent_id;
        $targetOrder = (int) ($existing->order ?? 0);

        DB::connection($this->connection)->table('categories')->where('id', $existing->id)->delete();

        if ($targetOrder > 0) {
            DB::connection($this->connection)
                ->table('categories')
                ->when($parentId !== null, fn ($query) => $query->where('parent_id', $parentId))
                ->where('order', '>', $targetOrder)
                ->decrement('order');
        }
    }
};
