<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAssetCategoryRequest;
use App\Http\Requests\UpdateAssetCategoryRequest;
use App\Http\Resources\AssetCategoryResource;
use App\Models\AssetCategory;
use App\Services\AssetCategoryService;
use Illuminate\Http\Request;

class AssetCategoryController extends Controller
{
    protected AssetCategoryService $service;

    public function __construct(AssetCategoryService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        $perPage = (int) $request->get('per_page', 15);
        $perPage = $perPage > 0 && $perPage <= 100 ? $perPage : 15;

        $categories = $this->service->paginate($perPage);

        return AssetCategoryResource::collection($categories);
    }

    public function store(StoreAssetCategoryRequest $request)
    {
        $category = $this->service->create($request->validated());

        return (new AssetCategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function show(AssetCategory $category)
    {
        return new AssetCategoryResource($category);
    }

    public function update(UpdateAssetCategoryRequest $request, AssetCategory $category)
    {
        $category = $this->service->update($category, $request->validated());

        return new AssetCategoryResource($category);
    }

    public function destroy(AssetCategory $category)
    {
        $this->service->delete($category);

        return response()->json(null, 204);
    }
}

