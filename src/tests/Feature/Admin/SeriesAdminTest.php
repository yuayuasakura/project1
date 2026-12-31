<?php

namespace Tests\Feature\Admin;

use App\Models\Series;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// 管理画面：シリーズの登録・編集
class SeriesAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ja');
        $this->admin = User::factory()->create(['is_admin' => true]);
    }

    public function test_シリーズを登録できて_グッズ登録の選択肢に出る(): void
    {
        $this->actingAs($this->admin)->post('/admin/series', ['name' => '2027春グッズ'])
            ->assertRedirect('/admin/series')
            ->assertSessionHas('status', '「2027春グッズ」を登録しました。');

        $this->assertDatabaseHas('series', ['name' => '2027春グッズ']);
        $this->actingAs($this->admin)->get('/admin/goods/create')->assertSee('2027春グッズ');
    }

    public function test_入力ミスは日本語で出る(): void
    {
        Series::forceCreate(['name' => 'デビューグッズ']);

        $this->actingAs($this->admin)->post('/admin/series', ['name' => ''])
            ->assertSessionHasErrors(['name' => 'シリーズ名を入力してください。']);
        $this->actingAs($this->admin)->post('/admin/series', ['name' => str_repeat('あ', 101)])
            ->assertSessionHasErrors(['name' => 'シリーズ名は100文字以下で入力してください。']);
        $this->actingAs($this->admin)->post('/admin/series', ['name' => 'デビューグッズ'])
            ->assertSessionHasErrors(['name' => 'このシリーズ名はすでに使われています。']);

        $this->assertSame(1, Series::count());
    }

    public function test_シリーズ名を編集できる(): void
    {
        $series = Series::forceCreate(['name' => '夏ツアー']);
        Series::forceCreate(['name' => '冬ツアー']);

        // 自分と同じ名前のままでも更新できる
        $this->actingAs($this->admin)->put("/admin/series/{$series->id}", ['name' => '夏ツアー'])
            ->assertSessionHasNoErrors();
        // ほかのシリーズと同じ名前にはできない
        $this->actingAs($this->admin)->put("/admin/series/{$series->id}", ['name' => '冬ツアー'])
            ->assertSessionHasErrors('name');

        $this->actingAs($this->admin)->put("/admin/series/{$series->id}", ['name' => '2026夏ツアー'])
            ->assertRedirect('/admin/series');
        $this->assertSame('2026夏ツアー', $series->fresh()->name);
    }
}
