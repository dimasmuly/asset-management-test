<?php

namespace App\Services;

use App\Models\AssetCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class AssetCategoryService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return AssetCategory::query()
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): AssetCategory
    {
        return AssetCategory::create($data);
    }

    public function update(AssetCategory $category, array $data): AssetCategory
    {
        $category->fill($data);
        $category->save();

        return $category;
    }

    public function delete(AssetCategory $category): void
    {
        $category->delete();
    }
}

