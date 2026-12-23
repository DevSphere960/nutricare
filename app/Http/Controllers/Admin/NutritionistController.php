<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreNutritionistRequest;
use App\Http\Requests\Admin\UpdateNutritionistRequest;
use App\Models\MealLog;
use App\Models\User;
use App\Services\AccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class NutritionistController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:active,suspended,deleted'],
            'sort' => ['nullable', 'in:name,patients,created,last_login'],
        ]);

        $query = User::role('nutritionist')
            ->with('nutritionistProfile')
            ->withCount('assignedPatientProfiles as patients_count');

        match ($filters['status'] ?? null) {
            'deleted' => $query->onlyTrashed(),
            'active', 'suspended' => $query->where('status', $filters['status']),
            default => null,
        };

        if ($s = $filters['search'] ?? null) {
            $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $s).'%';
            $query->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like)
                ->orWhereHas('nutritionistProfile', fn ($p) => $p->where('license_number', 'like', $like)->orWhere('specialization', 'like', $like)));
        }

        match ($filters['sort'] ?? 'name') {
            'patients' => $query->orderByDesc('patients_count'),
            'created' => $query->latest(),
            'last_login' => $query->orderByDesc('last_login_at'),
            default => $query->orderBy('name'),
        };

        return Inertia::render('Admin/Nutritionists/Index', [
            'filters' => (object) $filters,
            'nutritionists' => $query->paginate(12)->withQueryString()->through(fn (User $u) => $this->row($u)),
            'counts' => [
                'all' => User::role('nutritionist')->count(),
                'active' => User::role('nutritionist')->where('status', 'active')->count(),
                'suspended' => User::role('nutritionist')->where('status', 'suspended')->count(),
                'deleted' => User::role('nutritionist')->onlyTrashed()->count(),
            ],
        ]);
    }

    public function store(StoreNutritionistRequest $request): RedirectResponse
    {
        $user = $this->accounts->createNutritionist($request->validated());

        return back()->with('success', "{$user->name} was added. Login details were emailed to {$user->email}.");
    }

    public function show(User $nutritionist): Response
    {
        abort_unless($nutritionist->isNutritionist(), 404);
        $nutritionist->load('nutritionistProfile');
        $patientIds = $nutritionist->assignedPatientProfiles()->pluck('user_id');

        return Inertia::render('Admin/Nutritionists/Show', [
            'nutritionist' => $this->row($nutritionist->loadCount('assignedPatientProfiles as patients_count')) + [
                'bio' => $nutritionist->nutritionistProfile?->bio,
                'qualifications' => $nutritionist->nutritionistProfile?->qualifications ?? [],
                'clinic_name' => $nutritionist->nutritionistProfile?->clinic_name,
                'deleted_at' => $nutritionist->deleted_at?->toIso8601String(),
            ],
            'stats' => [
                'meals_7d' => MealLog::whereIn('patient_id', $patientIds)->where('logged_at', '>=', now()->subDays(7))->count(),
                'green_7d' => MealLog::whereIn('patient_id', $patientIds)->where('logged_at', '>=', now()->subDays(7))->where('zone', 'green')->count(),
                'messages_7d' => DB::table('messages')->join('conversations', 'conversations.id', '=', 'messages.conversation_id')
                    ->where('conversations.nutritionist_id', $nutritionist->id)->where('messages.created_at', '>=', now()->subDays(7))->count(),
            ],
            'patients' => User::whereIn('id', $patientIds)->with('patientProfile:id,user_id,last_meal_logged_at')
                ->orderBy('name')->get(['id', 'name', 'email', 'status'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email, 'status' => $p->status, 'initials' => $p->initials, 'last_meal_logged_at' => $p->patientProfile?->last_meal_logged_at?->toIso8601String()]),
        ]);
    }

    public function update(UpdateNutritionistRequest $request, User $nutritionist): RedirectResponse
    {
        abort_unless($nutritionist->isNutritionist(), 404);
        $data = $request->validated();

        DB::transaction(function () use ($nutritionist, $data) {
            $nutritionist->update(collect($data)->only(['name', 'email', 'phone', 'status'])->all());
            $nutritionist->nutritionistProfile()->updateOrCreate([], collect($data)->only(['license_number', 'specialization', 'title'])->all());
            if ($data['status'] === 'suspended') {
                $this->endSessions($nutritionist);
            }
        });

        return back()->with('success', 'Nutritionist updated.');
    }

    public function toggleStatus(User $nutritionist): RedirectResponse
    {
        abort_unless($nutritionist->isNutritionist(), 404);
        $nutritionist->update(['status' => $nutritionist->status === 'active' ? 'suspended' : 'active']);
        if ($nutritionist->status === 'suspended') {
            $this->endSessions($nutritionist);
        }

        return back()->with('success', $nutritionist->status === 'active' ? "{$nutritionist->name} was re-activated." : "{$nutritionist->name} was suspended. Their patients cannot use the app until re-activation.");
    }

    public function resendCredentials(User $nutritionist): RedirectResponse
    {
        abort_unless($nutritionist->isNutritionist(), 404);
        $this->accounts->resendCredentials($nutritionist);

        return back()->with('success', "New temporary password emailed to {$nutritionist->email}.");
    }

    public function destroy(User $nutritionist): RedirectResponse
    {
        abort_unless($nutritionist->isNutritionist(), 404);
        $this->endSessions($nutritionist);
        $nutritionist->update(['status' => 'suspended']);
        $nutritionist->delete();

        return redirect()->route('admin.nutritionists.index')->with('success', "{$nutritionist->name} was archived. You can restore the account from the Archived tab.");
    }

    public function restore(int $id): RedirectResponse
    {
        $user = User::onlyTrashed()->role('nutritionist')->findOrFail($id);
        $user->restore();
        $user->update(['status' => 'active']);

        return back()->with('success', "{$user->name} was restored.");
    }

    private function endSessions(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->tokens()->delete();
    }

    private function row(User $u): array
    {
        return [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone,
            'initials' => $u->initials,
            'avatar_url' => $u->avatar_url,
            'status' => $u->trashed() ? 'deleted' : $u->status,
            'license_number' => $u->nutritionistProfile?->license_number,
            'specialization' => $u->nutritionistProfile?->specialization,
            'title' => $u->nutritionistProfile?->title,
            'patients_count' => (int) ($u->patients_count ?? 0),
            'last_login_at' => $u->last_login_at?->toIso8601String(),
            'created_at' => $u->created_at?->toIso8601String(),
            'must_change_password' => $u->must_change_password,
        ];
    }
}
