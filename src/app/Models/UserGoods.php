<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserGoods extends Model
{
    protected $table = 'user_goods';
    protected $fillable = ['user_id', 'goods_id', 'quantity', 'collect_type', 'target_quantity'];

    // 目標回収個数の上限（入力ミスで極端な数字が入らないように）
    public const TARGET_MAX = 9999;

    // 管理方法（collect_type）の値
    public const TYPE_NONE    = 'none';     // 未選択（初期値）
    public const TYPE_ONE     = 'one';      // 1つでいい
    public const TYPE_COLLECT = 'collect';  // 回収

    // 画面に出す名前（プルダウンの並び順もこの順）
    public const TYPE_LABELS = [
        self::TYPE_NONE    => '未選択',
        self::TYPE_ONE     => '1つでいい',
        self::TYPE_COLLECT => '回収',
    ];

    /**
     * 回収率（0〜100 の整数。%）
     * 「回収」で目標回収個数を決めているときだけ計算する。それ以外は null
     * 目標より多く持っていても 100% まで
     */
    public function collectRate(): ?int
    {
        if ($this->collect_type !== self::TYPE_COLLECT || ! $this->target_quantity) {
            return null;
        }

        return (int) floor(min($this->quantity, $this->target_quantity) / $this->target_quantity * 100);
    }

    /**
     * 目標を達成しているか（目標回収個数を決めていて、所持数がそれ以上）
     * 目標より多く持っているときも達成にする
     */
    public function isAchieved(): bool
    {
        return $this->collectRate() === 100;
    }

    /**
     * いくつかのグッズをまとめた回収率（回収一覧の上に出す）
     * 目標を決めているグッズだけで「持っている数の合計 ÷ 目標の合計」を出す。目標より多い分は数えない
     * 目標を決めたグッズが1つもなければ null
     *
     * @param  iterable<UserGoods|null>  $userGoodsList
     * @return array{owned: int, target: int, rate: int}|null
     */
    public static function totalCollectRate(iterable $userGoodsList): ?array
    {
        $owned = 0;
        $target = 0;

        foreach ($userGoodsList as $userGoods) {
            if ($userGoods?->collectRate() === null) {
                continue;
            }
            $owned  += min($userGoods->quantity, $userGoods->target_quantity);
            $target += $userGoods->target_quantity;
        }

        if ($target === 0) {
            return null;
        }

        return ['owned' => $owned, 'target' => $target, 'rate' => (int) floor($owned / $target * 100)];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function goods(): BelongsTo
    {
        return $this->belongsTo(Goods::class, 'goods_id');
    }
}
