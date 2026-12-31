<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// 運営（管理画面を開ける人）にする／運営から外す
//   php artisan app:make-admin メールアドレス           … 運営にする
//   php artisan app:make-admin メールアドレス --remove  … 運営から外す
Artisan::command('app:make-admin {email} {--remove}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error("{$email} のユーザーは見つかりません。先に会員登録してください。");

        return 1;
    }

    $user->is_admin = ! $this->option('remove');
    $user->save();

    $this->info($user->is_admin
        ? "{$user->name}（{$email}）を運営にしました。"
        : "{$user->name}（{$email}）を運営から外しました。");

    return 0;
})->purpose('ユーザーを運営（管理画面を開ける人）にする');
