<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreAssetRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', 'unique:assets,code'],
            'asset_category_id' => ['required', 'integer', 'exists:asset_categories,id'],
            'location_id' => ['required', 'integer', 'exists:locations,id'],
            'status' => ['required', 'string', 'in:available,in_use,maintenance,retired'],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}

