<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AddressResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'label' => $this->label,
            'name' => $this->name,
            'phone' => $this->phone,
            'province' => $this->province,
            'district' => $this->district,
            'municipality' => $this->municipality,
            'ward' => $this->ward,
            'street' => $this->street,
            'is_default' => $this->is_default,
        ];
    }
}
