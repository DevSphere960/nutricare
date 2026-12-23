<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

/*
| Flutter mobile API. Every authenticated route requires a Sanctum token that
| belongs to an active patient and carries the "role:patient" ability.
*/

Route::prefix('v1')->name('api.v1.')->group(function () {
    // Public menu behind a restaurant QR code (no token needed).
    Route::get('/menus/{token}', [V1\MenuController::class, 'show'])->where('token', '[0-9a-z]{26}')->middleware('throttle:menu-public')->name('menus.show');

    Route::post('/auth/login', [V1\AuthController::class, 'login'])->middleware('throttle:login')->name('auth.login');

    Route::middleware(['auth:sanctum', 'active', 'role:patient', 'throttle:api'])->group(function () {
        Route::post('/auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/change-password', [V1\AuthController::class, 'changePassword'])->middleware('throttle:6,1')->name('auth.password');
        Route::post('/auth/refresh', [V1\AuthController::class, 'refresh'])->name('auth.refresh');

        Route::middleware('password.changed')->prefix('patient')->name('patient.')->group(function () {
            Route::get('/profile', [V1\ProfileController::class, 'show'])->name('profile.show');
            Route::put('/profile', [V1\ProfileController::class, 'update'])->name('profile.update');

            Route::get('/goals', [V1\GoalController::class, 'show'])->name('goals');

            Route::get('/meals', [V1\MealController::class, 'index'])->name('meals.index');
            Route::post('/meals', [V1\MealController::class, 'store'])->name('meals.store');
            Route::post('/meals/preview', [V1\MealController::class, 'preview'])->name('meals.preview');
            Route::get('/meals/{meal}', [V1\MealController::class, 'show'])->whereNumber('meal')->name('meals.show');
            Route::delete('/meals/{meal}', [V1\MealController::class, 'destroy'])->whereNumber('meal')->name('meals.destroy');

            Route::get('/menus/{token}', [V1\MenuController::class, 'personal'])->where('token', '[0-9a-z]{26}')->name('menus.personal');
            Route::get('/menu-items/{item}', [V1\MenuController::class, 'item'])->whereNumber('item')->name('menu-items.show');

            Route::post('/water', [V1\TrackingController::class, 'water'])->name('water');
            Route::post('/weight', [V1\TrackingController::class, 'weight'])->name('weight');
            Route::post('/activity', [V1\TrackingController::class, 'activity'])->name('activity');

            Route::get('/progress', [V1\ProgressController::class, 'show'])->name('progress');

            Route::get('/chat', [V1\ChatController::class, 'index'])->name('chat.index');
            Route::post('/chat', [V1\ChatController::class, 'store'])->middleware('throttle:chat-messages')->name('chat.store');
            Route::post('/chat/read', [V1\ChatController::class, 'markRead'])->name('chat.read');

            Route::post('/fcm-token', [V1\DeviceTokenController::class, 'store'])->name('fcm.store');
            Route::delete('/fcm-token', [V1\DeviceTokenController::class, 'destroy'])->name('fcm.destroy');

            Route::get('/notifications', [V1\NotificationController::class, 'index'])->name('notifications.index');
            Route::patch('/notifications/{notification}/read', [V1\NotificationController::class, 'markRead'])->whereNumber('notification')->name('notifications.read');
            Route::post('/notifications/read-all', [V1\NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        });
    });
});

// Private-channel authorisation for the mobile app (Bearer token): POST /api/broadcasting/auth
Broadcast::routes(['middleware' => ['auth:sanctum', 'active']]); // api.php already adds the /api prefix
