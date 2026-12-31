<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// 管理画面の権限：運営だけが /admin 以下を開ける。is_admin は会員登録やプロフィール編集からは変えられない
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    // /admin 以下のすべての画面（GET）
    private const ADMIN_PAGES = ['/admin/goods', '/admin/goods/create', '/admin/series', '/admin/series/create'];

    public function test_未ログインならログイン画面へ(): void
    {
        foreach (self::ADMIN_PAGES as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->post('/admin/goods')->assertRedirect('/login');
        $this->post('/admin/series')->assertRedirect('/login');
    }

    public function test_運営以外は403(): void
    {
        $user = User::factory()->create();   // is_admin は初期値の false

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($user)->get($url)->assertForbidden();
        }
        $this->actingAs($user)->post('/admin/goods', ['name' => 'x'])->assertForbidden();
        $this->actingAs($user)->post('/admin/series', ['name' => 'x'])->assertForbidden();
    }

    public function test_運営なら開ける(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        foreach (self::ADMIN_PAGES as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_新しいユーザーは運営ではない(): void
    {
        $this->assertFalse(User::factory()->create()->fresh()->is_admin);
    }

    public function test_会員登録で運営にはなれない(): void
    {
        $this->post('/register', [
            'name' => 'test', 'email' => 'new@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'is_admin' => 1,   // ← 勝手に送っても無視される
        ]);

        $this->assertFalse(User::where('email', 'new@example.com')->firstOrFail()->is_admin);
    }

    public function test_プロフィール編集で運営にはなれない(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch('/profile', ['name' => 'new name', 'email' => $user->email, 'is_admin' => 1]);

        $user->refresh();
        $this->assertSame('new name', $user->name);   // 名前は変わる
        $this->assertFalse($user->is_admin);           // 運営にはならない
    }

    public function test_コマンドで運営にできる(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);

        $this->artisan('app:make-admin', ['email' => 'owner@example.com'])->assertSuccessful();
        $this->assertTrue($user->fresh()->is_admin);

        $this->artisan('app:make-admin', ['email' => 'owner@example.com', '--remove' => true])->assertSuccessful();
        $this->assertFalse($user->fresh()->is_admin);

        $this->artisan('app:make-admin', ['email' => 'nobody@example.com'])->assertFailed();
    }
}
