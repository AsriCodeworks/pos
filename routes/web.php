<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ShiftController;
use App\Http\Livewire\DashboardWidget;
use App\Http\Livewire\Pos\Checkout;
use App\Http\Controllers\PosController;
use Spatie\Permission\Middlewares\RoleMiddleware;
use Spatie\Permission\Middlewares\PermissionMiddleware;
use Spatie\Permission\Middlewares\RoleOrPermissionMiddleware;
use App\Http\Livewire\Dashboard\SalesChart;
use App\Livewire\Products\Index as ProductsIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\Shifts\ShiftManager;
use App\Livewire\Sales\Index;
use App\Livewire\Shifts\UserSummary;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'role:cashier|admin'])->get('/pos', [PosController::class, 'index'])->name('pos');
Route::middleware(['auth','role:cashier|admin'])->group(function () {
    Route::get('/shifts/manage', ShiftManager::class)->name('shifts.manage');
    Route::get('shifts', [ShiftController::class,'index'])->name('shifts.index');
    Route::post('shifts/start', [ShiftController::class,'startShift'])->name('shifts.start');
    Route::post('shifts/{shift}/end', [ShiftController::class,'endShift'])->name('shifts.end');
});

Route::middleware('auth', 'role:admin')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/', function () {
        return view('dashboard'); // Blade view
    })->name('dashboard')->middleware('auth');

    Route::get('/products', ProductsIndex::class)->name('products.index');
    Route::get('/users', UsersIndex::class)->name('users.index');
    Route::get('/sales', Index::class)->name('sales.index');

    // Products (admin only)
    Route::resource('products', ProductController::class);

    // Shifts (cashiers)
    Route::get('/shifts/{shift}/summary', [ShiftController::class, 'summary'])->name('shifts.summary');

    // admin-only summary per user
    Route::get('/shifts/user-summary', UserSummary::class)->name('shifts.user.summary');
});

require __DIR__.'/auth.php';
