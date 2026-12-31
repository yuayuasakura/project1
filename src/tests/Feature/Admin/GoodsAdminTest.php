<?php

namespace Tests\Feature\Admin;

use App\Models\Goods;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

// 管理画面：グッズの登録・編集、入力ミス、画像の保存
class GoodsAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ja');

        // 画像は本物のフォルダではなく、テスト用の仮の場所に保存する
        config(['filesystems.default' => 'local']);   // local のときは public に保存する決まり
        Storage::fake('public');

        $this->admin = User::factory()->create(['is_admin' => true]);

        DB::table('members')->insert([['id' => 1, 'name' => 'ふうが', 'display_order' => 1]]);
        DB::table('categories')->insert([['id' => 1, 'name' => '缶バッジ'], ['id' => 2, 'name' => 'アクスタ']]);
        DB::table('series')->insert([['id' => 1, 'name' => 'デビューグッズ']]);
    }

    private function input(array $override = []): array
    {
        return array_merge([
            'name'         => '新しい缶バッジ',
            'category_id'  => 1,
            'member'       => '1',
            'series_id'    => 1,
            'release_date' => '2027-01-15',
            'image'        => UploadedFile::fake()->image('photo.jpg', 600, 600),
        ], $override);
    }

    public function test_グッズを登録すると画像も保存される(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input())
            ->assertRedirect('/admin/goods')
            ->assertSessionHas('status', '「新しい缶バッジ」を登録しました。');

        $goods = Goods::firstOrFail();
        $this->assertSame('新しい缶バッジ', $goods->name);
        $this->assertSame(1, (int) $goods->member_id);
        $this->assertSame('2027-01-15', substr((string) $goods->release_date, 0, 10));
        $this->assertStringStartsWith('goods/', $goods->image_path);
        Storage::disk('public')->assertExists($goods->image_path);
    }

    public function test_全員集合はメンバーなしで保存し_発売日は空でもいい(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['member' => 'group', 'release_date' => '']))
            ->assertSessionHasNoErrors();

        $goods = Goods::firstOrFail();
        $this->assertNull($goods->member_id);
        $this->assertNull($goods->release_date);
    }

    public function test_続けて登録するは種類_シリーズ_発売日だけ残す(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/goods', $this->input(['action' => 'continue']));

        $response->assertRedirect('/admin/goods/create')
            ->assertSessionHas('status', '「新しい缶バッジ」を登録しました。続けて登録できます。');
        $this->assertSame(['category_id' => 1, 'series_id' => 1, 'release_date' => '2027-01-15'], session()->getOldInput());

        // 次の登録画面では、残した項目が選ばれていて、グッズ名とメンバーは空
        $this->actingAs($this->admin)->get('/admin/goods/create')
            ->assertSee('<option value="1" selected>缶バッジ</option>', false)
            ->assertSee('<option value="1" selected>デビューグッズ</option>', false)
            ->assertSee('value="2027-01-15"', false)
            ->assertSee('<input type="text" id="name" name="name" value=""', false)
            ->assertDontSee('<option value="1" selected>ふうが</option>', false);
    }

    public function test_入力ミスは項目ごとに日本語で出て_入力した内容は残る(): void
    {
        $this->actingAs($this->admin)
            ->from('/admin/goods/create')
            ->post('/admin/goods', [
                'name' => str_repeat('あ', 101), 'category_id' => '', 'member' => '', 'series_id' => '',
                'release_date' => 'あした',
            ])
            ->assertRedirect('/admin/goods/create')
            ->assertSessionHasErrors([
                'name'         => 'グッズ名は100文字以下で入力してください。',
                'category_id'  => '種類を選んでください。',
                'member'       => 'メンバーを選んでください。',
                'series_id'    => 'シリーズを選んでください。',
                'release_date' => '発売日は正しい日付ではありません。',
                'image'        => '画像を選んでください。',
            ])
            ->assertSessionHasInput('name', str_repeat('あ', 101));

        $this->assertSame(0, Goods::count());

        // 画面では、その項目の下にメッセージが出る
        $this->actingAs($this->admin)->get('/admin/goods/create')
            ->assertSee('<p id="name-error" class="admin-error">グッズ名は100文字以下で入力してください。</p>', false)
            ->assertSee(str_repeat('あ', 101));
    }

    public function test_DBにない選択肢は登録できない(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['category_id' => 99, 'member' => '99', 'series_id' => 99]))
            ->assertSessionHasErrors(['category_id', 'member', 'series_id']);
    }

    public function test_画像の種類と大きさをチェックする(): void
    {
        // jpg・png・webp 以外はだめ
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['image' => UploadedFile::fake()->create('a.gif', 10, 'image/gif')]))
            ->assertSessionHasErrors(['image' => '画像は jpg・png・webp のどれかにしてください。']);
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['image' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')]))
            ->assertSessionHasErrors(['image' => '画像は jpg・png・webp のどれかにしてください。']);

        // 5MB を超えるとだめ（5MB ちょうどは OK）
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['image' => UploadedFile::fake()->image('big.jpg')->size(5 * 1024 + 1)]))
            ->assertSessionHasErrors(['image' => '画像は5MB以下にしてください。']);
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['image' => UploadedFile::fake()->image('ok.png')->size(5 * 1024)]))
            ->assertSessionHasNoErrors();

        // webp も OK
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['image' => UploadedFile::fake()->image('ok.webp')]))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Goods::count());
    }

    public function test_編集で画像を選ばなければ今の画像のまま(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input());
        $goods = Goods::firstOrFail();
        $oldPath = $goods->image_path;

        $this->actingAs($this->admin)->put("/admin/goods/{$goods->id}", $this->input(['name' => '名前を変えた', 'image' => null]))
            ->assertRedirect('/admin/goods')
            ->assertSessionHasNoErrors();

        $goods->refresh();
        $this->assertSame('名前を変えた', $goods->name);
        $this->assertSame($oldPath, $goods->image_path);
        Storage::disk('public')->assertExists($oldPath);
    }

    public function test_編集で画像を選ぶと差し替えて古い画像を消す(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input());
        $goods = Goods::firstOrFail();
        $oldPath = $goods->image_path;

        $this->actingAs($this->admin)->put("/admin/goods/{$goods->id}", $this->input(['image' => UploadedFile::fake()->image('new.png')]))
            ->assertSessionHasNoErrors();

        $goods->refresh();
        $this->assertNotSame($oldPath, $goods->image_path);
        Storage::disk('public')->assertExists($goods->image_path);
        Storage::disk('public')->assertMissing($oldPath);
    }

    public function test_ほかのグッズが使っている画像は消さない(): void
    {
        Storage::disk('public')->put('goods/shared.jpg', 'x');
        DB::table('goods')->insert([
            ['id' => 1, 'name' => 'A', 'member_id' => 1, 'category_id' => 1, 'series_id' => 1, 'image_path' => 'goods/shared.jpg'],
            ['id' => 2, 'name' => 'B', 'member_id' => 1, 'category_id' => 1, 'series_id' => 1, 'image_path' => 'goods/shared.jpg'],
        ]);

        $this->actingAs($this->admin)->put('/admin/goods/1', $this->input(['image' => UploadedFile::fake()->image('new.png')]))
            ->assertSessionHasNoErrors();

        Storage::disk('public')->assertExists('goods/shared.jpg');
    }

    public function test_編集画面には今の値が入っている(): void
    {
        DB::table('goods')->insert(['id' => 1, 'name' => '集合アクスタ', 'member_id' => null, 'category_id' => 2,
            'series_id' => 1, 'release_date' => '2026-04-01', 'image_path' => 'goods/a.jpg']);

        $this->actingAs($this->admin)->get('/admin/goods/1/edit')
            ->assertOk()
            ->assertSee('value="集合アクスタ"', false)
            ->assertSee('<option value="2" selected>アクスタ</option>', false)
            ->assertSee('<option value="group" selected>全員集合</option>', false)
            ->assertSee('value="2026-04-01"', false)
            ->assertSee('/storage/goods/a.jpg', false);
    }

    public function test_登録したグッズはユーザー側の一覧と検索にも出る(): void
    {
        $this->actingAs($this->admin)->post('/admin/goods', $this->input(['name' => '新作アクスタ', 'category_id' => 2]));
        $goods = Goods::firstOrFail();
        $user = User::factory()->create();

        $this->actingAs($user)->get('/goods')->assertSee('新作アクスタ');
        $this->actingAs($user)->get('/goods?keyword=' . urlencode('新作'))->assertSee('新作アクスタ');
        $this->actingAs($user)->get('/goods?category=2')->assertSee('新作アクスタ');
        $this->actingAs($user)->get("/goods/{$goods->id}")->assertOk()->assertSee('新作アクスタ');
    }

    public function test_グッズ一覧に項目と編集ボタンが出る(): void
    {
        DB::table('goods')->insert(['id' => 1, 'name' => '缶バッジ A', 'member_id' => 1, 'category_id' => 1,
            'series_id' => 1, 'release_date' => null, 'image_path' => 'goods/a.jpg']);

        $this->actingAs($this->admin)->get('/admin/goods')
            ->assertOk()
            ->assertSeeInOrder(['缶バッジ A', '缶バッジ', 'ふうが', 'デビューグッズ', '未定'])
            ->assertSee(route('admin.goods.edit', 1), false);
    }
}
