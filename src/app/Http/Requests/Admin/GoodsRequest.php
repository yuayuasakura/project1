<?php

namespace App\Http\Requests\Admin;

use App\Models\Goods;
use App\Models\Member;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 管理画面：グッズの登録・編集の入力チェック（だれが使えるかは routes/web.php の can:admin で確認している）
class GoodsRequest extends FormRequest
{
    // 画像の上限（KB）。5MB
    public const IMAGE_MAX_KB = 5 * 1024;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // 登録（POST）のときは画像が必須。編集（PUT）で画像を選ばなければ、今の画像をそのまま使う
        $isCreate = $this->isMethod('post');

        return [
            'name'         => ['required', 'string', 'max:100'],
            'category_id'  => ['required', 'integer', Rule::exists('categories', 'id')],
            // メンバーの id か、全員集合（group）。選べる値は DB のメンバーから決める
            'member'       => ['required', 'string', Rule::in([
                ...Member::pluck('id')->map(fn ($id) => (string) $id),
                Goods::MEMBER_GROUP,
            ])],
            'series_id'    => ['required', 'integer', Rule::exists('series', 'id')],
            'release_date' => ['nullable', 'date'],   // 未定のこともあるので任意
            'image'        => [$isCreate ? 'required' : 'nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:' . self::IMAGE_MAX_KB],
        ];
    }

    // 項目の下に出す日本語の名前
    public function attributes(): array
    {
        return [
            'name'         => 'グッズ名',
            'category_id'  => '種類',
            'member'       => 'メンバー',
            'series_id'    => 'シリーズ',
            'release_date' => '発売日',
            'image'        => '画像',
        ];
    }

    // 「5120KB」「jpg,jpeg,png,webp」より分かりやすい言い方にする
    public function messages(): array
    {
        return [
            'category_id.required' => '種類を選んでください。',
            'member.required'      => 'メンバーを選んでください。',
            'series_id.required'   => 'シリーズを選んでください。',
            'image.required'       => '画像を選んでください。',
            'image.mimes'          => '画像は jpg・png・webp のどれかにしてください。',
            'image.max'            => '画像は5MB以下にしてください。',
        ];
    }
}
