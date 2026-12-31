<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserGoods;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

// 目標回収個数の登録と、回収率の表示のテスト
class TargetQuantityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('ja');

        $this->user = User::factory()->create();

        DB::table('categories')->insert([['id' => 1, 'name' => '缶バッジ']]);
        DB::table('goods')->insert([
            ['id' => 1, 'name' => '缶バッジ A', 'member_id' => null, 'category_id' => 1],
            ['id' => 2, 'name' => '缶バッジ B', 'member_id' => null, 'category_id' => 1],
        ]);
    }

    private function row(int $goodsId, string $type, int $quantity, ?int $target = null, ?User $user = null): void
    {
        UserGoods::create([
            'user_id' => ($user ?? $this->user)->id, 'goods_id' => $goodsId,
            'collect_type' => $type, 'quantity' => $quantity, 'target_quantity' => $target,
        ]);
    }

    public function test_回収のグッズに目標回収個数を登録すると回収率が返る(): void
    {
        $this->row(1, 'collect', 3);

        $this->actingAs($this->user)->patchJson('/goods/1/target-quantity', ['target_quantity' => 10])
            ->assertOk()
            ->assertJsonPath('target_quantity', 10)
            ->assertJsonPath('collect_rate', 30);

        $this->assertDatabaseHas('user_goods', ['user_id' => $this->user->id, 'goods_id' => 1, 'target_quantity' => 10]);
    }

    public function test_空欄にすると未設定に戻る(): void
    {
        $this->row(1, 'collect', 3, 10);

        $this->actingAs($this->user)->patchJson('/goods/1/target-quantity', ['target_quantity' => null])
            ->assertOk()
            ->assertJsonPath('target_quantity', null)
            ->assertJsonPath('collect_rate', null);
    }

    public function test_回収以外のグッズには登録できない(): void
    {
        $this->row(1, 'one', 0);

        $this->actingAs($this->user)->patchJson('/goods/1/target-quantity', ['target_quantity' => 5])
            ->assertStatus(422)
            ->assertJsonPath('message', '目標回収個数は、管理方法を「回収」にしたグッズだけ登録できます。');

        // 所持状況をまだ登録していない（未選択）グッズもだめ
        $this->actingAs($this->user)->patchJson('/goods/2/target-quantity', ['target_quantity' => 5])
            ->assertStatus(422);
        $this->assertDatabaseMissing('user_goods', ['goods_id' => 2]);
    }

    public function test_正しくない個数はエラーになる(): void
    {
        $this->row(1, 'collect', 0);

        foreach ([0, -1, 'abc', UserGoods::TARGET_MAX + 1] as $value) {
            $this->actingAs($this->user)->patchJson('/goods/1/target-quantity', ['target_quantity' => $value])
                ->assertStatus(422);
        }

        $this->actingAs($this->user)->patchJson('/goods/1/target-quantity', ['target_quantity' => 0])
            ->assertJsonPath('message', '目標回収個数は1以上にしてください。');
    }

    public function test_回収率は目標を超えても100パーセントまで(): void
    {
        $this->row(1, 'collect', 15, 10);

        $this->assertSame(100, UserGoods::first()->collectRate());
    }

    public function test_所持数を変えると回収率も返る(): void
    {
        $this->row(1, 'collect', 1, 4);

        $this->actingAs($this->user)->patchJson('/goods/1/quantity', ['quantity' => 2])
            ->assertOk()
            ->assertJsonPath('collect_rate', 50);
    }

    public function test_回収一覧に全体の回収率が出る(): void
    {
        // 目標を超えた分（goods 1 の 5個のうち 3個）は数えない → (2 + 1) / (2 + 4) = 50%
        $this->row(1, 'collect', 5, 2);
        $this->row(2, 'collect', 1, 4);
        // ほかのユーザーの所持状況は数えない
        $this->row(1, 'collect', 0, 100, User::factory()->create());

        $this->actingAs($this->user)->get('/collections')
            ->assertOk()
            ->assertSee('3 / 6個（50%）')
            ->assertSee('5/2')
            ->assertSee('1/4');
    }

    public function test_目標を決めたグッズがなければ全体の回収率は出ない(): void
    {
        $this->row(1, 'collect', 2);

        $this->actingAs($this->user)->get('/collections')
            ->assertOk()
            ->assertDontSee('全体の回収率');
    }

    public function test_詳細画面に目標回収個数と回収率が出る(): void
    {
        $this->row(1, 'collect', 3, 10);

        $this->actingAs($this->user)->get('/goods/1')
            ->assertOk()
            ->assertSee('目標回収個数')
            ->assertSee('3 / 10個（30%）');
    }
}
