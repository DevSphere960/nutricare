<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRestaurantRequest;
use App\Http\Requests\Admin\UpdateRestaurantRequest;
use App\Models\MenuItem;
use App\Models\Restaurant;
use App\Services\AccountService;
use App\Services\MenuPresenter;
use App\Services\RestaurantInsights;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Admin: lists restaurants for the QR menu module and manages their single login. */
class RestaurantController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:active,suspended,deleted'],
        ]);

        $query = Restaurant::query()
            ->with('user:id,name,email,last_login_at,must_change_password,deleted_at')
            ->withCount(['items', 'categories', 'scanEvents as scans_30d' => fn ($q) => $q->where('created_at', '>=', now()->subDays(30))]);

        match ($filters['status'] ?? null) {
            'deleted' => $query->onlyTrashed(),
            'active', 'suspended' => $query->where('status', $filters['status']),
            default => null,
        };

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('city', 'like', $like)->orWhere('cuisine', 'like', $like)
                ->orWhereHas('user', fn ($u) => $u->where('email', 'like', $like)->orWhere('name', 'like', $like)));
        }

        return Inertia::render('Admin/Restaurants/Index', [
            'filters' => (object) $filters,
            'restaurants' => $query->orderBy('name')->paginate(12)->withQueryString()->through(fn (Restaurant $r) => $this->row($r)),
            'counts' => [
                'all' => Restaurant::count(),
                'active' => Restaurant::where('status', 'active')->count(),
                'suspended' => Restaurant::where('status', 'suspended')->count(),
                'deleted' => Restaurant::onlyTrashed()->count(),
            ],
        ]);
    }

    public function store(StoreRestaurantRequest $request): RedirectResponse
    {
        $restaurant = $this->accounts->createRestaurant($request->user(), $request->validated());

        return back()->with('success', "{$restaurant->name} was added. Login details were emailed to {$restaurant->user->email}.");
    }

    public function show(Restaurant $restaurant, RestaurantInsights $insights, MenuPresenter $presenter): Response
    {
        $restaurant->load(['user', 'qrCodes']);
        $categories = $restaurant->categories()->orderBy('sort_order')->get();
        $items = $restaurant->items()->with('nutrients')->orderBy('sort_order')->get();

        return Inertia::render('Admin/Restaurants/Show', [
            'restaurant' => $this->row($restaurant->loadCount(['items', 'categories'])) + [
                'address' => $restaurant->address,
                'logo_url' => $restaurant->logoUrl(),
                'declaration_accepted_at' => $restaurant->data_declaration_accepted_at?->toIso8601String(),
                'deleted_at' => $restaurant->deleted_at?->toIso8601String(),
            ],
            'stats' => $insights->summary($restaurant),
            'scansPerDay' => $insights->scansPerDay($restaurant),
            'qrCodes' => $restaurant->qrCodes->map(fn ($c) => [
                'id' => $c->id, 'label' => $c->label, 'url' => $c->url(), 'is_active' => $c->is_active,
                'scans_count' => $c->scans_count, 'last_scanned_at' => $c->last_scanned_at?->toIso8601String(),
            ]),
            'menu' => [
                'categories' => $categories->map(fn ($c) => ['id' => $c->id, 'parent_id' => $c->parent_id, 'name' => $c->getTranslation('name', 'en'), 'is_active' => $c->is_active]),
                'items' => $items->map(fn (MenuItem $i) => [
                    'id' => $i->id,
                    'category_id' => $i->menu_category_id,
                    'name' => $i->getTranslation('name', 'en'),
                    'price' => $i->price,
                    'is_available' => $i->is_available,
                    'energy_kcal' => $i->energy_kcal,
                    'energy_warning' => $i->hasEnergyWarning(),
                    'has_english' => (bool) $i->getTranslationWithoutFallback('name', 'en'),
                    'nutrition' => $presenter->nutrition($i),
                    'allergens' => $i->allergens ?? [],
                    'source' => $i->nutrition_source,
                ]),
            ],
            'allergenNames' => $presenter->vocabulary('en')['allergens'],
            'catalogue' => $presenter->catalogue('en'),
        ]);
    }

    public function update(UpdateRestaurantRequest $request, Restaurant $restaurant): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($restaurant, $data) {
            $restaurant->update(collect($data)->only(['name', 'cuisine', 'city', 'address', 'phone', 'default_locale', 'plan', 'plan_ends_at', 'status'])->all());
            $restaurant->user->update(['name' => $data['contact_name'], 'email' => $data['email'], 'status' => $data['status']]);
            if ($data['status'] === 'suspended') {
                $this->endSessions($restaurant);
            }
        });

        return back()->with('success', 'Restaurant updated.');
    }

    public function toggleStatus(Restaurant $restaurant): RedirectResponse
    {
        $status = $restaurant->status === 'active' ? 'suspended' : 'active';
        DB::transaction(function () use ($restaurant, $status) {
            $restaurant->update(['status' => $status]);
            $restaurant->user->update(['status' => $status]);
        });
        if ($status === 'suspended') {
            $this->endSessions($restaurant);
        }

        return back()->with('success', $status === 'active'
            ? "{$restaurant->name} was re-activated. Its menu is live again."
            : "{$restaurant->name} was suspended. Its QR menu is offline and the account is signed out.");
    }

    public function resendCredentials(Restaurant $restaurant): RedirectResponse
    {
        $this->accounts->resendCredentials($restaurant->user);

        return back()->with('success', "New temporary password emailed to {$restaurant->user->email}.");
    }

    public function destroy(Restaurant $restaurant): RedirectResponse
    {
        $this->endSessions($restaurant);
        DB::transaction(function () use ($restaurant) {
            $restaurant->update(['status' => 'suspended']);
            $restaurant->user->update(['status' => 'suspended']);
            $restaurant->delete();
            $restaurant->user->delete();
        });

        return redirect()->route('admin.restaurants.index')->with('success', "{$restaurant->name} was archived. You can restore it from the Archived tab.");
    }

    public function restore(int $id): RedirectResponse
    {
        $restaurant = Restaurant::onlyTrashed()->findOrFail($id);
        DB::transaction(function () use ($restaurant) {
            $restaurant->restore();
            $restaurant->update(['status' => 'active']);
            $restaurant->user->restore();
            $restaurant->user->update(['status' => 'active']);
        });

        return back()->with('success', "{$restaurant->name} was restored.");
    }

    private function endSessions(Restaurant $restaurant): void
    {
        DB::table('sessions')->where('user_id', $restaurant->user_id)->delete();
    }

    /** @return array<string, mixed> */
    private function row(Restaurant $r): array
    {
        return [
            'id' => $r->id,
            'name' => $r->name,
            'cuisine' => $r->cuisine,
            'city' => $r->city,
            'address' => $r->address,
            'phone' => $r->phone,
            'default_locale' => $r->default_locale,
            'plan' => $r->plan,
            'plan_ends_at' => $r->plan_ends_at?->toDateString(),
            'plan_expired' => $r->planExpired(),
            'status' => $r->trashed() ? 'deleted' : $r->status,
            'published' => $r->isPublished(),
            'declared' => $r->data_declaration_accepted_at !== null,
            'contact_name' => $r->user?->name,
            'email' => $r->user?->email,
            'last_login_at' => $r->user?->last_login_at?->toIso8601String(),
            'must_change_password' => (bool) $r->user?->must_change_password,
            'items_count' => (int) ($r->items_count ?? 0),
            'categories_count' => (int) ($r->categories_count ?? 0),
            'scans_30d' => (int) ($r->scans_30d ?? 0),
            'created_at' => $r->created_at?->toIso8601String(),
        ];
    }
}
