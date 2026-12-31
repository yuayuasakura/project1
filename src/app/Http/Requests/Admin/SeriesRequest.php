<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// 管理画面：シリーズの登録・編集の入力チェック
class SeriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // 同じ名前のシリーズは作れない（編集中のシリーズ自身は除く）
            'name' => ['required', 'string', 'max:100', Rule::unique('series', 'name')->ignore($this->route('series'))],
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'シリーズ名'];
    }
}
