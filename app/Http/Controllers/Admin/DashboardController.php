<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MealLog;
use App\Models\Message;
use App\Models\PushNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $today = today();

        return Inertia::render('Admin/Dashboard', [
            'kpis' => [
                'active_nutritionists' => User::role('nutritionist')->where('status', 'active')->count(),
                'suspended_nutritionists' => User::role('nutritionist')->where('status', 'suspended')->count(),
                'patients' => User::role('patient')->count(),
                'active_patients' => User::role('patient')->whereHas('patientProfile', fn ($q) => $q->where('last_meal_logged_at', '>=', now()->subDays(7)))->count(),
                'meals_today' => MealLog::whereDate('logged_at', $today)->count(),
                'messages_today' => Message::whereDate('created_at', $today)->count(),
            ],
            'mealsPerDay' => $this->mealsPerDay(),
            'zoneShare' => MealLog::where('logged_at', '>=', now()->subDays(7))
                ->selectRaw('zone, COUNT(*) as c')->groupBy('zone')->pluck('c', 'zone'),
            'nutritionists' => User::role('nutritionist')
                ->with('nutritionistProfile:id,user_id,specialization')
                ->withCount('assignedPatientProfiles as patients_count')
                ->orderByDesc('patients_count')
                ->limit(6)
                ->get(['id', 'name', 'email', 'status', 'last_login_at', 'avatar_path']),
            'health' => Inertia::defer(fn () => $this->health()),
        ]);
    }

    private function mealsPerDay(): array
    {
        $rows = MealLog::where('logged_at', '>=', today()->subDays(13))
            ->selectRaw('DATE(logged_at) as d, COUNT(*) as c')
            ->groupBy('d')
            ->pluck('c', 'd');

        return collect(range(13, 0))->map(function ($i) use ($rows) {
            $d = today()->subDays($i)->toDateString();

            return ['date' => $d, 'count' => (int) ($rows[$d] ?? 0)];
        })->all();
    }

    private function health(): array
    {
        $checks = [];

        $t = microtime(true);
        try {
            DB::select('select 1');
            $checks[] = ['name' => 'Database', 'ok' => true, 'detail' => round((microtime(true) - $t) * 1000, 1).' ms'];
        } catch (\Throwable $e) {
            $checks[] = ['name' => 'Database', 'ok' => false, 'detail' => 'Unreachable'];
        }

        $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count() : 0;
        $checks[] = ['name' => 'Queue', 'ok' => $failed === 0 && $pending < 500, 'detail' => "{$pending} pending · {$failed} failed (24 h)"];

        $push = PushNotification::where('created_at', '>=', now()->subDay())->selectRaw('status, COUNT(*) c')->groupBy('status')->pluck('c', 'status');
        $checks[] = ['name' => 'Push delivery', 'ok' => ($push['failed'] ?? 0) === 0, 'detail' => ($push['sent'] ?? 0).' sent · '.($push['stored'] ?? 0).' in-app · '.($push['failed'] ?? 0).' failed'];

        $checks[] = ['name' => 'FCM', 'ok' => app(\App\Services\FcmNotificationService::class)->isConfigured(), 'detail' => config('services.fcm.project_id') ?: 'Not configured'];

        $free = @disk_free_space(storage_path());
        $checks[] = ['name' => 'Storage', 'ok' => $free === false || $free > 1_000_000_000, 'detail' => $free ? round($free / 1_073_741_824, 1).' GB free' : 'n/a'];

        $checks[] = ['name' => 'PHP / Laravel', 'ok' => true, 'detail' => PHP_VERSION.' · '.app()->version()];

        return $checks;
    }
}
