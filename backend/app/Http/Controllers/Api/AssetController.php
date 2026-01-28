<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetRequest;
use App\Http\Requests\UpdateAssetRequest;
use App\Http\Resources\AssetResource;
use App\Models\Asset;
use App\Services\AssetService;
use Illuminate\Http\Request;

class AssetController extends Controller
{
    protected AssetService $service;

    public function __construct(AssetService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 15);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 15;

        $filters = [
            'search' => $request->get('search'),
            'category_id' => $request->get('category_id'),
            'location_id' => $request->get('location_id'),
            'status' => $request->get('status'),
        ];

        $assets = $this->service->paginate($filters, $perPage);

        return AssetResource::collection($assets);
    }

    public function store(StoreAssetRequest $request)
    {
        $asset = $this->service->create($request->validated());

        $asset->load(['category', 'location']);

        return (new AssetResource($asset))
            ->response()
            ->setStatusCode(201);
    }

    public function show($id)
    {
        $asset = $this->service->find((int) $id);

        return new AssetResource($asset);
    }

    public function update(UpdateAssetRequest $request, Asset $asset)
    {
        $asset = $this->service->update($asset, $request->validated());

        $asset->load(['category', 'location']);

        return new AssetResource($asset);
    }

    public function destroy(Asset $asset)
    {
        $this->service->delete($asset);

        return response()->json(null, 204);
    }
}

