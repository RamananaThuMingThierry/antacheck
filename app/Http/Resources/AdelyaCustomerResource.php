<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdelyaCustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'cardNumber' => $this->resource['cardNumber'],
            'name' => $this->resource['name'],
            'firstname' => $this->resource['firstname'],
            'email' => $this->resource['email'],
            'mobile' => $this->resource['mobile'],
            'gender' => $this->resource['gender'],
            'birth_date' => $this->resource['birth_date'],
            'address' => $this->resource['address'],
            'cin' => $this->resource['cin'],
            'photo' => $this->resource['photo'],
        ];
    }
}
