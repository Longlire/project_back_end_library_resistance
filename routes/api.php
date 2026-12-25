<?php

use App\Http\Controllers\Api\AdherentController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategorieController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\OuvrageController;
use App\Http\Controllers\Api\PretController;
use App\Http\Controllers\Api\ReservationController;
use App\Notifications\ResetPassword;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;

Route::post('/forgot-password', function (Request $request) {
    $request->validate(['email' => 'required|email']);

    try {
        $status = Password::sendResetLink(
            $request->only('email'),
            function ($user, $token) {
                $user->notify(new ResetPassword($token));
            }
        );
    } catch (Throwable $e) {
        report($e);

        return response()->json([
            'message' => 'The password reset email could not be sent.',
            'detail' => app()->environment('local') ? $e->getMessage() : null,
        ], 503);
    }

    return response()->json([
        'message' => __($status),
        'detail' => null,
    ], $status === Password::RESET_LINK_SENT ? 200 : 422);
});

Route::post('/reset-password', function (Request $request) {
    $request->validate([
        'token' => 'required',
        'email' => 'required|email',
        'password' => 'required|string|min:6|confirmed',
    ]);

    $status = Password::reset(
        $request->only('email', 'password', 'password_confirmation', 'token'),
        function ($user, $password) {
            $user->forceFill([
                'mot_de_passe' => Hash::make($password),
            ])->save();

            $user->tokens()->delete();
            event(new PasswordReset($user));
        }
    );

    return response()->json([
        'message' => __($status),
    ], $status === Password::PASSWORD_RESET ? 200 : 422);
});
Route::post('/register', [AuthController::class, 'register'])->name('api.register');
Route::post('/login', [AuthController::class, 'login'])->name('api.login');
Route::apiResource('books', OuvrageController::class)
    ->only(['index', 'show'])
    ->names('api.books');
Route::middleware(['auth:sanctum', 'active'])->group(function () {
    Route::get('/me', [AuthController::class, 'me'])->name('api.me');
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');

    Route::get('/dashboard', DashboardController::class)->name('api.dashboard');

    // Read-only access for all authenticated active users (adherent, bibliothecaire, admin)
    Route::apiResource('categories', CategorieController::class)
        ->parameters(['categories' => 'categorie'])
        ->only(['index', 'show'])
        ->names('api.categories');

    // Adherent self-service read/update (controller enforces ownership/restricted fields)
    Route::apiResource('adherents', AdherentController::class)
        ->parameters(['adherents' => 'adherent'])
        ->only(['show', 'update'])
        ->names('api.adherents');

    // Loans: list is scoped to own loans for adherent; show enforces ownership
    Route::apiResource('prets', PretController::class)
        ->parameters(['prets' => 'pret'])
        ->only(['index', 'show'])
        ->names('api.prets');

    // Reservations: adherent can list/create/show/cancel own reservations
    Route::apiResource('reservations', ReservationController::class)
        ->parameters(['reservations' => 'reservation'])
        ->only(['index', 'store', 'show', 'destroy'])
        ->names('api.reservations');

    Route::patch('reservations/{reservation}/annuler', [ReservationController::class, 'annuler'])
        ->name('api.reservations.annuler');

    // Staff & admin management actions
    Route::middleware('role:bibliothecaire,admin')->group(function () {
        Route::apiResource('categories', CategorieController::class)
            ->parameters(['categories' => 'categorie'])
            ->except(['index', 'show'])
            ->names('api.categories');

        Route::apiResource('books', OuvrageController::class)
            ->except(['index', 'show'])
            ->names('api.ouvrages');

        Route::apiResource('adherents', AdherentController::class)
            ->parameters(['adherents' => 'adherent'])
            ->only(['index', 'store', 'destroy'])
            ->names('api.adherents');

        Route::apiResource('prets', PretController::class)
            ->parameters(['prets' => 'pret'])
            ->only(['store', 'update', 'destroy'])
            ->names('api.prets');

        Route::match(['post', 'patch'], 'prets/{pret}/retour', [PretController::class, 'retour'])
            ->name('api.prets.retour');

        Route::patch('reservations/{reservation}/confirmer', [ReservationController::class, 'confirmer'])
            ->name('api.reservations.confirmer');
    });
});
