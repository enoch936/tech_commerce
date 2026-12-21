<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => data_get($this, 'id'),
            'name' => data_get($this, 'name'),
            'slug' => data_get($this, 'slug'),
            'description' => data_get($this, 'description'),
            'image' => data_get($this, 'image'),
        ];
    }
}
