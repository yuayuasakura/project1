<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Goods;
use App\Models\Member;
use App\Models\Series;
use App\Models\UserGoods;

class HomeController extends Controller
{
    public function index()
    {
        // メンバーから選ぶ
        $members = Member::orderBy('display_order')->get();

        // グッズの種類から選ぶ
        $categories = Category::orderBy('id')->get();

        // シリーズから選ぶ
        $series = Series::orderBy('id')->get();

        // シリーズのバナーに使う画像（シリーズの id => 画像のパス）
        // 集合柄（member_id が NULL）のグッズの画像を優先し、なければそのシリーズの最初のグッズの画像
        $seriesImages = Goods::whereNotNull('series_id')
            ->whereNotNull('image_path')
            ->orderBy('id')
            ->get(['id', 'series_id', 'member_id', 'image_path'])
            ->groupBy('series_id')
            ->map(fn ($goods) => ($goods->firstWhere('member_id', null) ?? $goods->first())->image_path);

        // 回収状況：自分が管理方法を「回収」にしたグッズ
        $allCollecting = UserGoods::with(['goods.member', 'goods.category', 'goods.series'])
            ->where('user_id', auth()->id())
            ->where('collect_type', UserGoods::TYPE_COLLECT)
            ->get();

        // トップに出すのは最大3件。並び順は
        //   ① 未達成（目標あり）… 達成率（持っている数 ÷ 集めたい数）が高い順 → 同じなら残りの個数が少ない順
        //   ② 未達成（目標未設定）… 達成率が出せないので、目標ありの未達成の後
        //   ③ 達成済み … 未達成が3件より少ないときに、残りの枠に入る
        // 同じ順位どうしはグッズの id 順
        $collecting = $allCollecting
            ->sortBy([
                fn ($a, $b) => $this->collectGroup($a) <=> $this->collectGroup($b),
                fn ($a, $b) => $this->collectRatio($b) <=> $this->collectRatio($a),   // 達成率が高い順
                fn ($a, $b) => $this->remaining($a) <=> $this->remaining($b),         // 残りが少ない順
                fn ($a, $b) => $a->goods_id <=> $b->goods_id,
            ])
            ->take(3)
            ->values();

        $collectingCount = $allCollecting->count();   // 「一覧を見る（全◯件）」の件数

        return view('home', compact('members', 'categories', 'series', 'seriesImages', 'collecting', 'collectingCount'));
    }

    // 並び順のグループ：0 … 未達成（目標あり）／1 … 未達成（目標未設定）／2 … 達成済み
    private function collectGroup(UserGoods $mine): int
    {
        if ($mine->isAchieved()) {
            return 2;
        }

        return $mine->target_quantity ? 0 : 1;
    }

    // 達成率（0〜1）。整数の % に切り捨てると差がなくなることがあるので、割り算のまま比べる
    private function collectRatio(UserGoods $mine): float
    {
        return $mine->target_quantity ? $mine->quantity / $mine->target_quantity : 0.0;
    }

    // 目標まで残りいくつか
    private function remaining(UserGoods $mine): int
    {
        return max(0, ($mine->target_quantity ?? 0) - $mine->quantity);
    }
}
