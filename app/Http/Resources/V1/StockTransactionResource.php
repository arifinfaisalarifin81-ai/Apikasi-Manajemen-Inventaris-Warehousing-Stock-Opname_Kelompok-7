<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Dipakai untuk StockIn maupun StockOut. */
class StockTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'status' => $this->status,
            'date' => $this->transaction_date->toDateString(),
            'warehouse' => $this->whenLoaded('warehouse', fn () => $this->warehouse->name),
            'destination' => $this->when(isset($this->destination), fn () => $this->destination),
            'notes' => $this->notes,
            'items' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'item_id' => $d->item_id, 'item' => $d->relationLoaded('item') ? $d->item?->name : null, 'quantity' => $d->quantity])),
        ];
    }
}
