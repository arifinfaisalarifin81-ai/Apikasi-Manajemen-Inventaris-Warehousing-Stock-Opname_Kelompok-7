<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StockResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'item' => ['id' => $this->item->id, 'code' => $this->item->code, 'name' => $this->item->name,
                'category' => $this->item->category?->name, 'unit' => $this->item->unit?->symbol, 'min_stock' => $this->item->min_stock],
            'warehouse' => ['id' => $this->warehouse->id, 'name' => $this->warehouse->name],
            'location' => $this->location?->code,
            'quantity' => (int) $this->quantity,
            'low' => $this->quantity <= $this->item->min_stock,
        ];
    }
}
