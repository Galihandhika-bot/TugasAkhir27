<?php

namespace App\Services;

use App\Models\Bundle;
use App\Models\RoomCategory;

/**
 * Aturan bundling yang dipakai web (`Admin\BundleController`) dan API
 * (`Api\AdminController`), supaya tipe room dan daftar item F&B tidak pernah
 * berbeda antara dua kanal.
 */
class BundleActions
{
    /**
     * Lengkapi payload dengan `room_type` yang diturunkan dari kategori room.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function withCategory(array $data): array
    {
        $categoryId = $data['room_category_id'] ?? null;

        if ($categoryId === null) {
            return $data;
        }

        $category = RoomCategory::query()->findOrFail($categoryId);
        $data['room_category_id'] = $category->id;
        $data['room_type'] = $category->name;

        return $data;
    }

    /**
     * Ganti daftar item F&B bundling.
     *
     * @param  array<int, array{fnb_item_id: int, quantity: int}>  $fnbItems
     */
    public function syncFnbItems(Bundle $bundle, array $fnbItems): void
    {
        $syncData = [];

        foreach ($fnbItems as $item) {
            $syncData[$item['fnb_item_id']] = ['quantity' => $item['quantity']];
        }

        $bundle->fnbItems()->sync($syncData);
    }
}
