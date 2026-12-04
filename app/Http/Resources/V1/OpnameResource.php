<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OpnameResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'status' => $this->status,
            'date' => $this->opname_date->toDateString(),
            'warehouse' => $this->whenLoaded('warehouse', fn () => $this->warehouse->name),
        ];
    }
}
