<?php

use App\Http\Controllers\Auth\GoogleController;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'))->name('landing');

Route::middleware('guest')->group(function (): void {
    Route::get('/auth/google/redirect', [GoogleController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('auth.google.redirect');

    Route::get('/auth/google/callback', [GoogleController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('auth.google.callback');
});

Route::get('/status', fn () => view('account.status', [
    'user' => auth()->user(),
]))
    ->middleware('auth')
    ->name('account.status');

Route::get('/app/logout', function () {
    if (! auth()->check()) {
        return redirect('/app/login');
    }

    return view('account.logout');
})->name('app.logout.confirm');

Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('landing');
})->middleware('auth')->name('logout');

Route::post('/demo', function (Request $request) {
    abort_unless(config('digincome.demo'), 404);

    $user = User::query()
        ->where('email', config('digincome.demo_email'))
        ->where('is_super_admin', false)
        ->first();

    abort_if($user === null, 404, 'Akun demo belum tersedia.');

    Auth::login($user);
    $request->session()->regenerate();

    return redirect()->intended('/app');
})->name('demo.login');
