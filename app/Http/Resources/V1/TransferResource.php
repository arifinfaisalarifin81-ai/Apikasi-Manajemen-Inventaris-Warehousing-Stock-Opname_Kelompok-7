<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransferResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id, 'code' => $this->code, 'status' => $this->status,
            'date' => $this->transfer_date->toDateString(),
            'from' => $this->whenLoaded('fromWarehouse', fn () => $this->fromWarehouse->name),
            'to' => $this->whenLoaded('toWarehouse', fn () => $this->toWarehouse->name),
            'has_discrepancy' => $this->has_discrepancy,
            'notes' => $this->notes,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'received_at' => $this->received_at?->toIso8601String(),
            'items' => $this->whenLoaded('details', fn () => $this->details->map(fn ($d) => [
                'detail_id' => $d->id, 'item_id' => $d->item_id, 'item' => $d->relationLoaded('item') ? $d->item?->name : null,
                'sent' => $d->quantity_sent, 'received' => $d->quantity_received])),
        ];
    }
}
