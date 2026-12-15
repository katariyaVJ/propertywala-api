<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/admin/revenue-pdf', function () {
    $user = auth()->user();
    if (!$user || !$user->isAdmin()) {
        abort(403);
    }

    $records = \App\Models\ProMembership::with('user')->latest()->get();
    $monthlyRevenue = (float) \App\Models\ProMembership::whereMonth('created_at', now()->month)
        ->whereYear('created_at', now()->year)
        ->sum('price_paid');
    $totalRevenue = (float) \App\Models\ProMembership::sum('price_paid');
    $activeCount = \App\Models\ProMembership::where('status', 'Active')->count();

    return view('filament.revenue-pdf', compact('records', 'monthlyRevenue', 'totalRevenue', 'activeCount'));
})->middleware('auth')->name('admin.revenue.pdf');
