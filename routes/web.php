<?php

use App\Http\Controllers\Admin\DashboarAdminController;
use App\Http\Controllers\Admin\AdminTransactionController;
use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AdminTunnelController;
use App\Http\Controllers\Admin\RouterosStatusController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Tripay\CallbackPaymentController;
use App\Http\Controllers\TunnelController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserPasswordProfileController;
use App\Http\Controllers\UserProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('kebijakan-privasi', [PageController::class, 'privacy'])->name('pages.privacy');
Route::get('syarat-ketentuan', [PageController::class, 'terms'])->name('pages.terms');

require __DIR__ . '/auth.php';

Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('panduan', [PageController::class, 'guide'])->name('pages.guide');
    Route::get('search', SearchController::class)->name('search');

    Route::controller(InvoiceController::class)->group(function () {
        Route::get('topup/transaksi', 'create')->name('topup.create');
        Route::post('topup/transaksi', 'store')->name('topup.store');
        Route::get('topup/riwayat', 'history')->name('topup.history');
        Route::get('topup/riwayat/export', 'export')->name('topup.export');
        Route::get('topup/{reference}/detail', 'show')->name('topup.show');
    });

    Route::controller(TunnelController::class)->group(function () {
        Route::get('tunnels/monitoring', 'monitoring')->name('tunnels.monitoring');
        Route::get('tunnels/export', 'export')->name('tunnels.export');
        Route::get('tunnels/create', 'create')->name('tunnels.create');
        Route::post('tunnels/create', 'store')->name('tunnels.store');
        Route::get('tunnels', 'index')->name('tunnels.index');
        Route::get('tunnels/details/{tunnel:username}', 'show')->name('tunnels.show');
        Route::put('tunnels/details/{tunnel:username}', 'update')->name('tunnels.update');
        Route::post('tunnels/details/{tunnel:username}/renew', 'renew')->name('tunnels.renew');
        Route::patch('tunnels/details/{tunnel:username}/auto-renew', 'toggleAutoRenew')->name('tunnels.auto-renew');
        Route::delete('tunnels/details/{tunnel}', 'destroy')->name('tunnels.delete');
    });

    Route::controller(UserProfileController::class)->group(function () {
        Route::get('profile/{user:phone}', 'edit')->name('profile.edit');
        Route::put('profile/{user:phone}', 'update')->name('profile.update');
    });

    Route::patch('profile/{user:phone}/password', [UserPasswordProfileController::class, 'updateProfilePassword'])
        ->name('profilePassword.update');

    // Area admin
    Route::middleware('only.admin')->group(function () {
        Route::get('admin/dashboard', DashboarAdminController::class)->name('admin.dashboard');
        Route::get('admin/tunnels', [AdminTunnelController::class, 'index'])->name('admin.tunnels');
        Route::get('admin/tunnels/export', [AdminTunnelController::class, 'export'])->name('admin.tunnels.export');
        Route::get('admin/transaksi', [AdminTransactionController::class, 'index'])->name('admin.transactions');
        Route::get('admin/transaksi/export', [AdminTransactionController::class, 'export'])->name('admin.transactions.export');
        Route::get('admin/log-aktivitas', [ActivityLogController::class, 'index'])->name('admin.activity');
        Route::get('admin/log-aktivitas/export', [ActivityLogController::class, 'export'])->name('admin.activity.export');
        Route::get('admin/routeros', [RouterosStatusController::class, 'index'])->name('admin.routeros');
        Route::post('admin/routeros/check', [RouterosStatusController::class, 'check'])->name('admin.routeros.check');
        Route::get('admin/pengaturan', [SettingController::class, 'index'])->name('admin.settings');
        Route::put('admin/pengaturan', [SettingController::class, 'update'])->name('admin.settings.update');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('roles/assign/{user}', [RoleController::class, 'assign'])->name('roles.assign');
    });
});

Route::post('confirm-payment', [CallbackPaymentController::class, 'handle']);
