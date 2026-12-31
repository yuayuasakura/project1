<?php

use App\Http\Controllers\Admin\GoodsController as AdminGoodsController;
use App\Http\Controllers\Admin\SeriesController as AdminSeriesController;
use App\Http\Controllers\BulkOneController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\GoodsController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserGoodsController;
use App\Http\Controllers\WishController;
use Illuminate\Support\Facades\Route;

// Breeze はログイン後に dashboard へ移動するので、トップページへ転送する
Route::redirect('/dashboard', '/')->name('dashboard');

Route::middleware('auth')->group(function () {
    // トップページ（未ログインなら auth ミドルウェアでログイン画面へ）
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // プロフィール（Breeze）
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // グッズ
    Route::get('/goods', [GoodsController::class, 'index'])->name('goods.index');
    Route::get('/goods/{goods}', [GoodsController::class, 'show'])->name('goods.show');

    // 回収一覧（管理方法が「回収」のグッズだけ）
    Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');

    // 所持状況（Ajax）
    Route::patch('/goods/{goods}/quantity', [UserGoodsController::class, 'updateQuantity'])->name('user-goods.quantity');
    Route::patch('/goods/{goods}/collect-type', [UserGoodsController::class, 'updateCollectType'])->name('user-goods.collect-type');
    Route::patch('/goods/{goods}/target-quantity', [UserGoodsController::class, 'updateTargetQuantity'])->name('user-goods.target-quantity');

    // まとめて各1に登録（Ajax）
    Route::get('/user-goods/bulk-one/candidates', [BulkOneController::class, 'candidates'])->name('user-goods.bulk-one.candidates');
    Route::post('/user-goods/bulk-one', [BulkOneController::class, 'store'])->name('user-goods.bulk-one.store');
    Route::post('/user-goods/bulk-one/undo', [BulkOneController::class, 'undo'])->name('user-goods.bulk-one.undo');

    // 欲しい！（Ajax）
    Route::post('/goods/{goods}/wish', [WishController::class, 'toggle'])->name('wishes.toggle');
});

// 管理画面（運営だけ）。未ログインならログイン画面へ（auth）、運営以外は 403（can:admin … AppServiceProvider の Gate）
// 削除はユーザーの回収データに影響するので作らない
Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/goods', [AdminGoodsController::class, 'index'])->name('goods.index');
    Route::get('/goods/create', [AdminGoodsController::class, 'create'])->name('goods.create');
    Route::post('/goods', [AdminGoodsController::class, 'store'])->name('goods.store');
    Route::get('/goods/{goods}/edit', [AdminGoodsController::class, 'edit'])->name('goods.edit');
    Route::put('/goods/{goods}', [AdminGoodsController::class, 'update'])->name('goods.update');

    Route::get('/series', [AdminSeriesController::class, 'index'])->name('series.index');
    Route::get('/series/create', [AdminSeriesController::class, 'create'])->name('series.create');
    Route::post('/series', [AdminSeriesController::class, 'store'])->name('series.store');
    Route::get('/series/{series}/edit', [AdminSeriesController::class, 'edit'])->name('series.edit');
    Route::put('/series/{series}', [AdminSeriesController::class, 'update'])->name('series.update');
});

require __DIR__.'/auth.php';
