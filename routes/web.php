<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\QrMenuLoginController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PatientAchievementController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\PatientGoalController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrMenuController;
use App\Http\Controllers\Restaurant;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check()
    ? redirect()->route(auth()->user()->homeRoute())
    : redirect()->route('login'));

/* There is deliberately no /register route: admins create nutritionists, nutritionists create patients. */
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:login')->name('login.store');
});

/* ------------------------------------------------- customer QR menu (TR/EN) */
// The printed QR code encodes /m/{token}. Anyone can browse; patients sign in with their app credentials.
Route::middleware('menu.locale')->group(function () {
    Route::get('/m/{token}', [QrMenuController::class, 'show'])->where('token', '[0-9a-z]{26}')->middleware('throttle:menu-public')->name('qr-menu.show');

    Route::get('/menu/login', [QrMenuLoginController::class, 'create'])->name('qr-menu.login');
    Route::post('/menu/login', [QrMenuLoginController::class, 'store'])->middleware('throttle:login')->name('qr-menu.login.store');

    Route::middleware(['auth', 'active', 'role:patient'])->group(function () {
        Route::post('/menu/logout', [QrMenuLoginController::class, 'destroy'])->name('qr-menu.logout');

        Route::middleware('password.changed')->group(function () {
            Route::get('/menu/my-meals', [QrMenuController::class, 'home'])->name('qr-menu.home');
            Route::post('/m/{token}/preview', [QrMenuController::class, 'preview'])->where('token', '[0-9a-z]{26}')->middleware('throttle:api')->name('qr-menu.preview');
            Route::post('/m/{token}/meals', [QrMenuController::class, 'storeMeal'])->where('token', '[0-9a-z]{26}')->middleware('throttle:api')->name('qr-menu.meals.store');
        });
    });
});

// Signed, short-lived attachment downloads (shared by web and the mobile app).
Route::get('/attachments/{message}', AttachmentController::class)->middleware(['signed', 'throttle:60,1'])->name('attachments.show');

Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/password/change', [PasswordController::class, 'edit'])->name('password.change');
    Route::put('/password/change', [PasswordController::class, 'update'])->middleware('throttle:6,1')->name('password.change.update');

    Route::middleware('password.changed')->group(function () {
        /* ---------------------------------------------------------- shared */
        Route::middleware('role:admin,nutritionist')->group(function () {
            Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
            Route::post('/profile/avatar', [ProfileController::class, 'avatar'])->name('profile.avatar');
            Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
        });

        /* ----------------------------------------------------------- admin */
        Route::prefix('admin')->name('admin.')->middleware('role:admin')->group(function () {
            Route::get('/dashboard', Admin\DashboardController::class)->name('dashboard');
            Route::get('/nutritionists', [Admin\NutritionistController::class, 'index'])->name('nutritionists.index');
            Route::post('/nutritionists', [Admin\NutritionistController::class, 'store'])->name('nutritionists.store');
            Route::get('/nutritionists/{nutritionist}', [Admin\NutritionistController::class, 'show'])->withTrashed()->name('nutritionists.show');
            Route::put('/nutritionists/{nutritionist}', [Admin\NutritionistController::class, 'update'])->name('nutritionists.update');
            Route::patch('/nutritionists/{nutritionist}/status', [Admin\NutritionistController::class, 'toggleStatus'])->name('nutritionists.status');
            Route::post('/nutritionists/{nutritionist}/credentials', [Admin\NutritionistController::class, 'resendCredentials'])->name('nutritionists.credentials');
            Route::delete('/nutritionists/{nutritionist}', [Admin\NutritionistController::class, 'destroy'])->name('nutritionists.destroy');
            Route::post('/nutritionists/{id}/restore', [Admin\NutritionistController::class, 'restore'])->whereNumber('id')->name('nutritionists.restore');

            Route::get('/restaurants', [Admin\RestaurantController::class, 'index'])->name('restaurants.index');
            Route::post('/restaurants', [Admin\RestaurantController::class, 'store'])->name('restaurants.store');
            Route::get('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'show'])->withTrashed()->name('restaurants.show');
            Route::put('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'update'])->name('restaurants.update');
            Route::patch('/restaurants/{restaurant}/status', [Admin\RestaurantController::class, 'toggleStatus'])->name('restaurants.status');
            Route::post('/restaurants/{restaurant}/credentials', [Admin\RestaurantController::class, 'resendCredentials'])->name('restaurants.credentials');
            Route::delete('/restaurants/{restaurant}', [Admin\RestaurantController::class, 'destroy'])->name('restaurants.destroy');
            Route::post('/restaurants/{id}/restore', [Admin\RestaurantController::class, 'restore'])->whereNumber('id')->name('restaurants.restore');
        });

        /* ------------------------------------------------------ restaurant */
        // Single login per restaurant. Every query is scoped to the signed-in account's restaurant.
        Route::prefix('restaurant')->name('restaurant.')->middleware(['role:restaurant', 'restaurant.account'])->group(function () {
            Route::get('/dashboard', Restaurant\DashboardController::class)->name('dashboard');

            Route::get('/menu', [Restaurant\MenuController::class, 'index'])->name('menu');
            Route::post('/menu/reorder', [Restaurant\MenuController::class, 'reorder'])->name('menu.reorder');
            Route::post('/categories', [Restaurant\MenuController::class, 'storeCategory'])->name('categories.store');
            Route::put('/categories/{category}', [Restaurant\MenuController::class, 'updateCategory'])->whereNumber('category')->name('categories.update');
            Route::delete('/categories/{category}', [Restaurant\MenuController::class, 'destroyCategory'])->whereNumber('category')->name('categories.destroy');

            Route::get('/items/create', [Restaurant\MenuItemController::class, 'create'])->name('items.create');
            Route::post('/items', [Restaurant\MenuItemController::class, 'store'])->name('items.store');
            Route::get('/items/{item}/edit', [Restaurant\MenuItemController::class, 'edit'])->whereNumber('item')->name('items.edit');
            // POST (with _method=PUT) so that a photo can be sent as multipart.
            Route::put('/items/{item}', [Restaurant\MenuItemController::class, 'update'])->whereNumber('item')->name('items.update');
            Route::patch('/items/{item}/availability', [Restaurant\MenuItemController::class, 'toggleAvailability'])->whereNumber('item')->name('items.availability');
            Route::delete('/items/{item}', [Restaurant\MenuItemController::class, 'destroy'])->whereNumber('item')->name('items.destroy');

            Route::get('/qr-codes', [Restaurant\QrCodeController::class, 'index'])->name('qr.index');
            Route::post('/qr-codes', [Restaurant\QrCodeController::class, 'store'])->name('qr.store');
            Route::put('/qr-codes/{code}', [Restaurant\QrCodeController::class, 'update'])->whereNumber('code')->name('qr.update');
            Route::post('/qr-codes/{code}/rotate', [Restaurant\QrCodeController::class, 'rotate'])->whereNumber('code')->name('qr.rotate');
            Route::delete('/qr-codes/{code}', [Restaurant\QrCodeController::class, 'destroy'])->whereNumber('code')->name('qr.destroy');
            Route::get('/qr-codes/{code}/download.{format}', [Restaurant\QrCodeController::class, 'download'])->whereNumber('code')->whereIn('format', ['svg', 'png'])->name('qr.download');

            Route::get('/settings', [Restaurant\SettingsController::class, 'edit'])->name('settings');
            Route::put('/settings', [Restaurant\SettingsController::class, 'update'])->name('settings.update');
            Route::post('/settings/declaration', [Restaurant\SettingsController::class, 'acceptDeclaration'])->name('settings.declaration');
            Route::put('/settings/locale', [Restaurant\SettingsController::class, 'locale'])->name('settings.locale');
        });

        /* ---------------------------------------------------- nutritionist */
        Route::middleware('role:nutritionist')->group(function () {
            Route::get('/dashboard', DashboardController::class)->name('dashboard');

            Route::get('/patients', [PatientController::class, 'index'])->name('patients.index');
            Route::post('/patients', [PatientController::class, 'store'])->name('patients.store');

            Route::middleware('patient.owner')->prefix('/patients/{patient}')->name('patients.')->group(function () {
                Route::get('/', [PatientController::class, 'show'])->name('show');
                Route::put('/', [PatientController::class, 'update'])->name('update');
                Route::patch('/status', [PatientController::class, 'toggleStatus'])->name('status');
                Route::post('/credentials', [PatientController::class, 'resendCredentials'])->name('credentials');
                Route::post('/goals', [PatientGoalController::class, 'store'])->name('goals.store');
                Route::post('/achievements', [PatientAchievementController::class, 'store'])->name('achievements.store');
                Route::delete('/achievements/{achievement}', [PatientAchievementController::class, 'destroy'])->name('achievements.destroy');
            });

            Route::get('/chat/{conversation?}', [ChatController::class, 'index'])->name('chat.index');
            Route::get('/chat/{conversation}/history', [ChatController::class, 'history'])->name('chat.history');
            Route::post('/chat/{conversation}/messages', [ChatController::class, 'store'])->middleware('throttle:chat-messages')->name('chat.store');
            Route::post('/chat/{conversation}/read', [ChatController::class, 'read'])->name('chat.read');

            Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::post('/notifications', [NotificationController::class, 'store'])->middleware('throttle:push')->name('notifications.store');
        });
    });
});
