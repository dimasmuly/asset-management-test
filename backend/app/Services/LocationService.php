<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LocationService
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Location::query()
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): Location
    {
        return Location::create($data);
    }

    public function update(Location $location, array $data): Location
    {
        $location->fill($data);
        $location->save();

        return $location;
    }

    public function delete(Location $location): void
    {
        $location->delete();
    }
}

