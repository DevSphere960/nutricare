<?php

namespace App\Http\Requests\Admin;

class UpdateRestaurantRequest extends StoreRestaurantRequest
{
    protected function accountId(): ?int
    {
        return $this->route('restaurant')?->user_id;
    }
}
