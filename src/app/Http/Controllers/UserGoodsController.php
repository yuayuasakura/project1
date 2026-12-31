<?php

namespace App\Http\Controllers;

use App\Models\Goods;
use App\Models\UserGoods;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserGoodsController extends Controller
{
    // 所持数の更新（Ajax）
    public function updateQuantity(Request $request, Goods $goods)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $userGoods = $this->findOrNew($goods);
        $userGoods->quantity = $validated['quantity'];
        $userGoods->save();

        return response()->json($this->toJson($userGoods));
    }

    // 管理方法の切り替え（Ajax）
    public function updateCollectType(Request $request, Goods $goods)
    {
        $validated = $request->validate([
            'collect_type' => ['required', Rule::in(array_keys(UserGoods::TYPE_LABELS))],
        ]);

        $userGoods = $this->findOrNew($goods);
        $userGoods->collect_type = $validated['collect_type'];
        $userGoods->save();

        return response()->json($this->toJson($userGoods));
    }

    // 目標回収個数の更新（Ajax）。空欄（null）なら未設定に戻す
    public function updateTargetQuantity(Request $request, Goods $goods)
    {
        $validated = $request->validate([
            'target_quantity' => ['nullable', 'integer', 'min:1', 'max:' . UserGoods::TARGET_MAX],
        ]);

        $userGoods = $this->findOrNew($goods);

        // 目標回収個数は、管理方法が「回収」のグッズだけ
        if ($userGoods->collect_type !== UserGoods::TYPE_COLLECT) {
            throw ValidationException::withMessages([
                'target_quantity' => '目標回収個数は、管理方法を「回収」にしたグッズだけ登録できます。',
            ]);
        }

        $userGoods->target_quantity = $validated['target_quantity'] ?? null;
        $userGoods->save();

        return response()->json($this->toJson($userGoods));
    }

    // 自分の所持状況を探す。まだなければ新しく用意する
    private function findOrNew(Goods $goods): UserGoods
    {
        $userGoods = UserGoods::firstOrNew(
            ['user_id' => auth()->id(), 'goods_id' => $goods->id],
            ['quantity' => 0, 'collect_type' => UserGoods::TYPE_NONE]   // 新しく作るときの初期値（未選択）
        );

        if ($userGoods->exists) {
            Gate::authorize('update', $userGoods);       // ⑥の Policy で確認
        }

        return $userGoods;
    }

    // 返す JSON の形（routing.md に書いたものと同じ）
    private function toJson(UserGoods $userGoods): array
    {
        return [
            'goods_id'     => $userGoods->goods_id,
            'quantity'     => $userGoods->quantity,
            'collect_type' => $userGoods->collect_type,
            'owned'        => $userGoods->quantity > 0,
            'target_quantity' => $userGoods->target_quantity,
            'collect_rate'    => $userGoods->collectRate(),   // 回収率（%）。目標が未設定なら null
        ];
    }
}
