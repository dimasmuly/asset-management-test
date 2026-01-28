<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\JsonResource;

class AssetLogResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'from_location' => $this->whenLoaded('fromLocation', function () {
                return $this->fromLocation ? $this->fromLocation->only(['id', 'name', 'code']) : null;
            }),
            'to_location' => $this->whenLoaded('toLocation', function () {
                return $this->toLocation ? $this->toLocation->only(['id', 'name', 'code']) : null;
            }),
            'from_status' => $this->from_status,
            'to_status' => $this->to_status,
            'description' => $this->description,
            'created_at' => $this->created_at,
        ];
    }
}

