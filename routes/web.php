<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => view('welcome'))->name('home');
Route::get('/about', fn () => view('about'))->name('about');
Route::get('/how-it-works', fn () => view('how-it-works'))->name('how-it-works');
Route::get('/contact', fn () => view('contact'))->name('contact');

/*
|--------------------------------------------------------------------------
| LOGIN & AUTHENTICATION
|--------------------------------------------------------------------------
*/

Route::get('/login', fn () => view('auth.role-selection'))->name('login');

Route::get('/login/{role}', function ($role) {
    abort_unless(in_array($role, ['admin', 'faculty', 'student']), 404);
    return view('auth.login-form', compact('role'));
})->name('login.role');

Route::post('/login/process/{role}', function (Request $request, $role) {
    $credentials = $request->validate([
        'email' => 'required|email',
        'password' => 'required'
    ]);

    if (!Auth::attempt($credentials)) {
        return back()->withErrors(['email' => 'Invalid login']);
    }

    if (Auth::user()->role !== $role) {
        Auth::logout();
        return back()->withErrors(['email' => 'Wrong role']);
    }

    return redirect()->intended('/redirect-to-dashboard');
})->name('login.process');

Route::get('/redirect-to-dashboard', function () {
    $role = Auth::user()->role;

    return match ($role) {
        'admin' => redirect()->route('admin.dashboard'),
        'faculty' => redirect()->route('faculty.dashboard'),
        'student' => redirect()->route('student.dashboard'),
        default => redirect()->route('login')
    };
})->name('dashboard.redirect');

/*
|--------------------------------------------------------------------------
| PASSWORD RESET
|--------------------------------------------------------------------------
*/

Route::get('/forgot-password', fn () => view('auth.forgot-password'))->name('password.request');

Route::post('/forgot-password/send', function (Request $request) {
    return back()->with('success', 'Reset code sent (mock)');
})->name('password.email');

Route::post('/verify-code', function () {
    return redirect()->route('password.reset', ['token' => 'testtoken']);
})->name('password.verify');

Route::get('/reset-password/{token}', fn () => view('auth.reset-password'))->name('password.reset');

Route::post('/reset-password', function () {
    return redirect()->route('login')->with('success', 'Password reset');
})->name('password.update');

/*
|--------------------------------------------------------------------------
| ADMIN ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->as('admin.')->group(function () {
    Route::get('/dashboard', fn () => view('admin.dashboard'))->name('dashboard');
    Route::get('/departments', fn () => view('admin.index'))->name('departments');
    Route::get('/department/{code}', fn ($code) => view('admin.department-detail', compact('code')))->name('department-detail');
    Route::get('/criteria', fn () => view('admin.criteria'))->name('criteria');
    Route::get('/reports', fn () => view('admin.reports'))->name('reports');
});

/*
|--------------------------------------------------------------------------
| FACULTY ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('faculty')->as('faculty.')->group(function () {
    Route::get('/dashboard', fn () => view('faculty.dashboard'))->name('dashboard');
    Route::get('/profile', fn () => view('faculty.profile'))->name('profile');
    Route::get('/evaluations', fn () => view('faculty.evaluations'))->name('evaluations');
    Route::get('/subjects', fn () => view('faculty.subjects'))->name('subjects');
    Route::get('/reports', fn () => view('faculty.reports'))->name('reports');
});

/*
|--------------------------------------------------------------------------
| STUDENT ROUTES
|--------------------------------------------------------------------------
*/

Route::prefix('student')->as('student.')->group(function () {
    Route::get('/dashboard', fn () => view('student.dashboard'))->name('dashboard');
    Route::get('/evaluate', fn () => view('student.evaluate'))->name('evaluate');
    Route::get('/evaluation/history', fn () => view('student.history'))->name('history');
    Route::get('/profile', fn () => view('student.profile'))->name('profile');
});