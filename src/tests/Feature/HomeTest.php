<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserGoods;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// トップページ：回収状況の数字と、メンバー・種類・シリーズのリンクのテスト
class HomeTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        DB::table('members')->insert([['id' => 1, 'name' => 'ふうが', 'display_order' => 1]]);
        DB::table('categories')->insert([['id' => 1, 'name' => '缶バッジ']]);
        DB::table('series')->insert([['id' => 1, 'name' => 'デビューグッズ'], ['id' => 2, 'name' => '画像なしシリーズ']]);
        DB::table('goods')->insert([
            ['id' => 1, 'name' => 'A', 'member_id' => 1,    'category_id' => 1, 'series_id' => 1, 'image_path' => 'goods/a.jpg'],
            ['id' => 2, 'name' => 'B', 'member_id' => null, 'category_id' => 1, 'series_id' => 1, 'image_path' => 'goods/all.jpg'],
            ['id' => 3, 'name' => 'C', 'member_id' => 1,    'category_id' => 1, 'series_id' => 2, 'image_path' => null],
        ]);
    }

    private function row(int $goodsId, string $type, int $quantity, ?int $target = null, ?User $user = null): void
    {
        UserGoods::create([
            'user_id' => ($user ?? $this->user)->id, 'goods_id' => $goodsId,
            'collect_type' => $type, 'quantity' => $quantity, 'target_quantity' => $target,
        ]);
    }

    // 回収状況のカード（<li>）を、上から順に取り出す
    private function cards(): array
    {
        $html = $this->actingAs($this->user)->get('/')->assertOk()->getContent();
        preg_match('#<ul class="home-collect-list[^"]*">(.*?)</ul>#s', $html, $list);
        preg_match_all('#<li[^>]*>(.*?)</li>#s', $list[1] ?? '', $m);

        return $m[1];
    }

    public function test_回収のグッズが0件なら案内と回収ページへのリンク(): void
    {
        $this->row(1, 'one', 3);   // 回収ではないグッズは出さない

        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertSee('回収中のグッズはありません')
            ->assertSee('回収ページへ')
            ->assertDontSee('<ul class="home-collect-list', false);
    }

    public function test_グッズごとに所持数と目標をそのまま表示する(): void
    {
        $this->row(1, 'collect', 2, 10);
        // ほかのユーザーの分は出さない
        $this->row(2, 'collect', 7, 9, User::factory()->create());

        $cards = $this->cards();
        $this->assertCount(1, $cards);
        $this->assertStringContainsString('<span class="home-collect-owned">2</span><span class="home-collect-target">/10</span>', $cards[0]);
        $this->assertStringContainsString('home-collect-overlay', $cards[0]);       // 未達成は暗くする
        $this->assertStringContainsString('10個中2個、未達成', $cards[0]);          // 読み上げ用
        $this->assertStringContainsString(route('goods.show', 1), $cards[0]);       // 詳細へのリンク
        $this->assertStringContainsString('ふうが 缶バッジ', $cards[0]);
        $this->assertStringContainsString('デビューグッズ', $cards[0]);
    }

    public function test_目標より多く持っていたらそのまま表示して達成にする(): void
    {
        $this->row(1, 'collect', 12, 10);

        $card = $this->cards()[0];
        $this->assertStringContainsString('<b>12</b>/10', $card);
        $this->assertStringContainsString('達成</span>', $card);
        $this->assertStringContainsString('10個中12個、達成', $card);
        $this->assertStringNotContainsString('home-collect-overlay', $card);         // 達成は暗くしない
    }

    public function test_並び順は未達成が先で達成済みが後(): void
    {
        $this->row(1, 'collect', 3, 3);    // 達成
        $this->row(2, 'collect', 0, 5);    // 未達成
        $this->row(3, 'collect', 1);       // 目標未設定 → 未達成として扱う

        $cards = $this->cards();
        $this->assertStringContainsString(route('goods.show', 2), $cards[0]);
        $this->assertStringContainsString(route('goods.show', 3), $cards[1]);
        $this->assertStringContainsString('目標未設定、1個所持', $cards[1]);
        $this->assertStringContainsString('/ー', $cards[1]);
        $this->assertStringContainsString(route('goods.show', 1), $cards[2]);
    }

    // テスト用のグッズを足す（id 4〜）
    private function addGoods(int ...$ids): void
    {
        foreach ($ids as $id) {
            DB::table('goods')->insert(['id' => $id, 'name' => "G{$id}", 'member_id' => null, 'category_id' => 1, 'series_id' => null, 'image_path' => null]);
        }
    }

    public function test_最大3件で_一覧を見るに全件数を出す(): void
    {
        $this->addGoods(4, 5, 6);
        foreach ([1, 2, 3, 4, 5] as $id) {
            $this->row($id, 'collect', 0, 2);
        }
        $this->row(6, 'one', 0);                                     // 「1つでいい」は数えない
        $this->row(2, 'collect', 0, 2, User::factory()->create());   // ほかのユーザーの分も数えない

        $this->assertCount(3, $this->cards());
        $this->actingAs($this->user)->get('/')->assertSee('一覧を見る（全5件）');
    }

    public function test_未達成は達成率が高い順_同じなら残りが少ない順(): void
    {
        $this->addGoods(4);
        $this->row(1, 'collect', 1, 4);   // 25%
        $this->row(2, 'collect', 2, 4);   // 50%・残り2
        $this->row(3, 'collect', 1, 2);   // 50%・残り1 → 同じ 50% なら残りが少ないこちらが先
        $this->row(4, 'collect', 2, 3);   // 66.6%（整数の%に切り捨てても 66 で一番高い）

        $cards = $this->cards();
        $this->assertCount(3, $cards);   // 25% のグッズ 1 は4番目なので出ない
        $this->assertStringContainsString(route('goods.show', 4), $cards[0]);
        $this->assertStringContainsString(route('goods.show', 3), $cards[1]);
        $this->assertStringContainsString(route('goods.show', 2), $cards[2]);
    }

    public function test_未達成が3件より少なければ残りの枠に達成済みを出す(): void
    {
        $this->addGoods(4);
        $this->row(1, 'collect', 5, 5);   // 達成
        $this->row(2, 'collect', 9, 3);   // 達成（目標より多い）
        $this->row(3, 'collect', 1, 3);   // 未達成
        $this->row(4, 'collect', 6, 6);   // 達成

        $cards = $this->cards();
        $this->assertCount(3, $cards);
        $this->assertStringContainsString(route('goods.show', 3), $cards[0]);   // 未達成が先頭
        $this->assertStringContainsString('達成</span>', $cards[1]);
        $this->assertStringContainsString('達成</span>', $cards[2]);
        $this->actingAs($this->user)->get('/')->assertSee('一覧を見る（全4件）');
    }

    public function test_横スクロールはしない(): void
    {
        $this->actingAs($this->user)->get('/')->assertDontSee('is-scroll', false);
    }

    public function test_画像がないグッズは種類のアイコンを出す(): void
    {
        DB::table('categories')->where('id', 1)->update(['image_path' => 'categories/badge.jpg']);
        $this->row(3, 'collect', 0, 2);   // goods 3 は画像なし

        $card = $this->cards()[0];
        $this->assertStringContainsString('home-collect-icon', $card);
        $this->assertStringContainsString('/storage/categories/badge.jpg', $card);
    }

    public function test_並び順は検索_回収状況_メンバー_種類_シリーズ(): void
    {
        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertSeeInOrder(['name="keyword"', '回収状況', 'メンバー', '種類', 'シリーズ'], false);
    }

    public function test_リンク先は今までと同じ(): void
    {
        $this->actingAs($this->user)->get('/')
            ->assertOk()
            ->assertSee('action="' . route('goods.index') . '"', false)
            ->assertSee(route('collections.index'), false)
            ->assertSee(route('goods.index', ['member' => 1]), false)
            ->assertSee(route('goods.index', ['member' => 'group']), false)
            ->assertSee(route('goods.index', ['category' => 1]), false)
            ->assertSee(route('goods.index', ['series' => 1]), false)
            ->assertSee(route('goods.index', ['series' => 2]), false);
    }

    public function test_シリーズのバナーは集合柄の画像を優先し_なければ背景色(): void
    {
        $html = $this->actingAs($this->user)->get('/')->assertOk()->getContent();

        // シリーズ1：メンバーの画像（a.jpg）より、集合柄の画像（all.jpg）を使う
        $this->assertStringContainsString('/storage/goods/all.jpg', $html);
        $this->assertStringNotContainsString('/storage/goods/a.jpg', $html);
        // シリーズ2：画像がないので背景色のバナー
        $this->assertMatchesRegularExpression('#class="home-banner is-noimage">\s*<span class="home-banner-name">画像なしシリーズ#', $html);
    }

    public function test_ログインしていなければログイン画面へ(): void
    {
        $this->get('/')->assertRedirect('/login');
    }
}
