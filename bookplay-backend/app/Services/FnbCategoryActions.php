<?php

namespace App\Services;

use App\Models\FnbCategory;
use Illuminate\Support\Facades\DB;

/**
 * Aturan hapus kategori F&B — dipakai web `FnbCategoryController` dan API
 * (`Api\AdminController`), supaya keduanya tidak pernah berbeda.
 *
 * Kategori tidak pernah dihapus permanen: kategori dinonaktifkan dan semua
 * item di dalamnya ditandai tidak tersedia (riwayat booking tetap utuh).
 */
class FnbCategoryActions
{
    public function deactivate(FnbCategory $category): string
    {
        DB::transaction(function () use ($category): void {
            $category->items()->update(['is_available' => false]);
            $category->update(['is_active' => false]);
        });

        $itemsCount = $category->items()->count();

        return "Category {$category->name} deactivated."
            .($itemsCount > 0 ? " {$itemsCount} menu item(s) were also deactivated." : '');
    }
}
