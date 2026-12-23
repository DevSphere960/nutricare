<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Requests\Restaurant\UpdateSettingsRequest;
use App\Services\MenuItemService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Restaurant profile, dashboard language and the data-responsibility declaration. */
class SettingsController extends RestaurantAreaController
{
    public function edit(Request $request): Response
    {
        $restaurant = $this->restaurant($request);

        return Inertia::render('Restaurant/Settings', [
            'restaurant' => [
                'name' => $restaurant->name,
                'description' => MenuItemService::translations($restaurant->getTranslations('description')),
                'opening_hours' => MenuItemService::translations($restaurant->getTranslations('opening_hours')),
                'cuisine' => $restaurant->cuisine,
                'address' => $restaurant->address,
                'city' => $restaurant->city,
                'phone' => $restaurant->phone,
                'email' => $restaurant->email,
                'default_locale' => $restaurant->default_locale,
                'show_prices' => $restaurant->show_prices,
                'logo_url' => $restaurant->logoUrl(),
                'cover_url' => $restaurant->coverUrl(),
                'declaration_accepted_at' => $restaurant->data_declaration_accepted_at?->toIso8601String(),
                'plan' => $restaurant->plan,
                'plan_ends_at' => $restaurant->plan_ends_at?->toDateString(),
            ],
            'account' => ['email' => $request->user()->email, 'locale' => app()->getLocale()],
        ]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        $restaurant = $this->restaurant($request);
        $data = $request->validated();

        $restaurant->fill([
            'description' => MenuItemService::translations($data['description'] ?? []),
            'opening_hours' => MenuItemService::translations($data['opening_hours'] ?? []),
            ...collect($data)->only(['cuisine', 'address', 'city', 'phone', 'email', 'default_locale'])->all(),
            'show_prices' => $data['show_prices'] ?? $restaurant->show_prices,
        ]);

        foreach (['logo', 'cover'] as $image) {
            $file = $request->file($image);
            if ($file || ($data["remove_{$image}"] ?? false)) {
                if ($restaurant->{"{$image}_path"}) {
                    Storage::disk('public')->delete($restaurant->{"{$image}_path"});
                }
                $restaurant->{"{$image}_path"} = $file?->store("restaurants/{$restaurant->id}", 'public');
            }
        }
        $restaurant->save();

        return back()->with('success', __('menu.settings_saved'));
    }

    /** The restaurant, as food business operator, accepts responsibility for the declared data. */
    public function acceptDeclaration(Request $request): RedirectResponse
    {
        $request->validate(['accept' => ['accepted']]);
        $this->restaurant($request)->update(['data_declaration_accepted_at' => now()]);

        return back()->with('success', __('menu.declaration_accepted'));
    }

    public function locale(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', Rule::in(config('menu.locales'))]]);
        $request->user()->update(['locale' => $data['locale']]);

        return back();
    }
}
