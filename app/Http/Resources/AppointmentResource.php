<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AppointmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference' => $this->reference,
            'status' => $this->status->value,
            'starts_at' => $this->starts_at->toIso8601String(),
            'ends_at' => $this->ends_at->toIso8601String(),
            'service' => [
                'id' => $this->service->id,
                'name' => $this->service->name,
                'price_egp' => $this->service->price_egp,
            ],
            'staff' => ['id' => $this->staff->id, 'name' => $this->staff->name],
            'client' => ['id' => $this->client->id, 'name' => $this->client->name],
            'cancelled_at' => $this->cancelled_at?->toIso8601String(),
        ];
    }
}
