<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

/** Base for /restaurant/* controllers. The restaurant comes from EnsureRestaurantAccount, never from input. */
abstract class RestaurantAreaController extends Controller
{
    protected function restaurant(Request $request): Restaurant
    {
        return $request->attributes->get('restaurant');
    }
}
