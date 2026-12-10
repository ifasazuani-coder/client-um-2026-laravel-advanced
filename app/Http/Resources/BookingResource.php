<?php

namespace App\Http\Resources;

use App\Models\Booking;
use App\Models\Facility;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Booking */
class BookingResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            ...$this->resource->only([
                'uuid', 'starts_at', 'ends_at', 'purpose', 'attendees', 'status',
                'created_at', 'updated_at',
            ]),
            'facility' => $this->whenLoaded('facility', fn (Facility $facility) => $facility->only([
                'uuid', 'name', 'type', 'capacity', 'opens_at', 'closes_at', 'created_at', 'updated_at',
            ])),
            'user' => $this->whenLoaded('user', fn (User $user) => $user->only(['uuid', 'name'])),
        ];
    }
}
