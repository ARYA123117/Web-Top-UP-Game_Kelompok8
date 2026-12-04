<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\NicknameController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Halaman publik
|--------------------------------------------------------------------------
*/
Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/game/{game:slug}', [GameController::class, 'show'])->name('game.show');
Route::post('/game/{game:slug}/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:12,1')
    ->name('checkout.store');

Route::post('/game/{game:slug}/cek-nickname', [NicknameController::class, 'check'])
    ->middleware('throttle:20,1')
    ->name('game.nickname');

Route::get('/invoice/{invoice}', [InvoiceController::class, 'show'])->name('invoice.show');
Route::get('/invoice/{invoice}/status', [InvoiceController::class, 'status'])
    ->middleware('throttle:60,1')
    ->name('invoice.status');

Route::post('/invoice/{invoice}/pay', [InvoiceController::class, 'pay'])
    ->middleware('throttle:15,1')
    ->name('invoice.pay');

Route::post('/invoice/{invoice}/keluhan', [\App\Http\Controllers\TicketController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('ticket.store');

Route::get('/cek-pesanan', [TrackController::class, 'index'])->name('track');
Route::post('/cek-pesanan', [TrackController::class, 'search'])
    ->middleware('throttle:20,1')
    ->name('track.search');

/*
|--------------------------------------------------------------------------
| Admin
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:6,1')->name('login.submit');

    Route::middleware('admin')->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('balance', [Admin\DashboardController::class, 'balance'])->name('balance');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/retry', [Admin\OrderController::class, 'retry'])->name('orders.retry');
        Route::post('orders/{order}/recheck', [Admin\OrderController::class, 'recheck'])->name('orders.recheck');
        Route::post('orders/{order}/refunded', [Admin\OrderController::class, 'refunded'])->name('orders.refunded');
        Route::post('orders/{order}/manual/{action}', [Admin\OrderController::class, 'manual'])
            ->whereIn('action', ['paid', 'done', 'cancel', 'fail'])->name('orders.manual');
        Route::patch('orders/{order}/note', [Admin\OrderController::class, 'note'])->name('orders.note');

        Route::get('games', [Admin\GameController::class, 'index'])->name('games.index');
        Route::get('games/create', [Admin\GameController::class, 'create'])->name('games.create');
        Route::get('games/import', [Admin\GameController::class, 'import'])->name('games.import');
        Route::post('games/import', [Admin\GameController::class, 'importStore'])->name('games.import.store');
        Route::post('games/{game}/toggle', [Admin\GameController::class, 'toggle'])->name('games.toggle');
        Route::delete('games/{game}', [Admin\GameController::class, 'destroy'])->name('games.destroy');
        Route::post('games', [Admin\GameController::class, 'store'])->name('games.store');
        Route::get('games/{game}/edit', [Admin\GameController::class, 'edit'])->name('games.edit');
        Route::put('games/{game}', [Admin\GameController::class, 'update'])->name('games.update');

        Route::get('products', [Admin\ProductController::class, 'index'])->name('products.index');
        Route::post('products/sync', [Admin\ProductController::class, 'sync'])->name('products.sync');
        Route::post('products', [Admin\ProductController::class, 'store'])->name('products.store');
        Route::delete('products/{product}', [Admin\ProductController::class, 'destroy'])->name('products.destroy');
        Route::patch('products/{product}', [Admin\ProductController::class, 'update'])->name('products.update');

        Route::get('keluhan', [Admin\TicketController::class, 'index'])->name('tickets.index');
        Route::get('keluhan/{ticket}', [Admin\TicketController::class, 'show'])->name('tickets.show');
        Route::post('keluhan/{ticket}/balas', [Admin\TicketController::class, 'reply'])->name('tickets.reply');
        Route::post('keluhan/{ticket}/selesai', [Admin\TicketController::class, 'resolve'])->name('tickets.resolve');

        Route::get('hero', [Admin\HeroSlideController::class, 'index'])->name('hero.index');
        Route::post('hero', [Admin\HeroSlideController::class, 'store'])->name('hero.store');
        Route::put('hero/interval', [Admin\HeroSlideController::class, 'interval'])->name('hero.interval');
        Route::put('hero/{slide}', [Admin\HeroSlideController::class, 'update'])->name('hero.update');
        Route::delete('hero/{slide}', [Admin\HeroSlideController::class, 'destroy'])->name('hero.destroy');

        Route::get('tim', [Admin\TeamMemberController::class, 'index'])->name('team.index');
        Route::put('tim/{member}', [Admin\TeamMemberController::class, 'update'])->name('team.update');

        Route::get('laporan', [Admin\ReportController::class, 'index'])->name('report.index');
        Route::get('laporan/unduh', [Admin\ReportController::class, 'download'])->name('report.download');

        Route::get('settings', [Admin\AccountController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\AccountController::class, 'update'])->middleware('throttle:6,1')->name('settings.update');
        Route::put('settings/maintenance', [Admin\AccountController::class, 'maintenance'])->name('settings.maintenance');
    });
});
