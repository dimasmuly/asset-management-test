<?php

namespace App\Services;

use App\Models\Asset;
use App\Models\AssetLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class AssetService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Asset::query()
            ->with(['category', 'location']);

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                    ->orWhere('code', 'like', '%' . $search . '%');
            });
        }

        if (!empty($filters['category_id'])) {
            $query->where('asset_category_id', $filters['category_id']);
        }

        if (!empty($filters['location_id'])) {
            $query->where('location_id', $filters['location_id']);
        }

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        $query->orderByDesc('created_at');

        return $query->paginate($perPage);
    }

    public function find(int $id): Asset
    {
        return Asset::with([
            'category',
            'location',
            'logs.fromLocation',
            'logs.toLocation',
        ])->findOrFail($id);
    }

    public function create(array $data): Asset
    {
        return DB::transaction(function () use ($data) {
            $asset = Asset::create($data);

            return $asset;
        });
    }

    public function update(Asset $asset, array $data): Asset
    {
        return DB::transaction(function () use ($asset, $data) {
            $original = $asset->only([
                'location_id',
                'status',
            ]);

            $asset->fill($data);
            $dirty = $asset->getDirty();
            $asset->save();

            $locationChanged = Arr::has($dirty, 'location_id');
            $statusChanged = Arr::has($dirty, 'status');

            if ($locationChanged || $statusChanged) {
                AssetLog::create([
                    'asset_id' => $asset->id,
                    'from_location_id' => $locationChanged ? $original['location_id'] : null,
                    'to_location_id' => $locationChanged ? $asset->location_id : null,
                    'from_status' => $statusChanged ? $original['status'] : null,
                    'to_status' => $statusChanged ? $asset->status : null,
                    'description' => $this->buildDescription($locationChanged, $statusChanged),
                ]);
            }

            return $asset;
        });
    }

    public function delete(Asset $asset): void
    {
        $asset->delete();
    }

    protected function buildDescription(bool $locationChanged, bool $statusChanged): string
    {
        if ($locationChanged && $statusChanged) {
            return 'Location and status changed';
        }

        if ($locationChanged) {
            return 'Location changed';
        }

        if ($statusChanged) {
            return 'Status changed';
        }

        return 'Asset updated';
    }
}

