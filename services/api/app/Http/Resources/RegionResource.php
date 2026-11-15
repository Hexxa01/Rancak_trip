<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'province_code' => $this->province->code, 'regency_code' => $this->regency_code, 'name' => $this->name, 'type' => $this->type];
    }
}
