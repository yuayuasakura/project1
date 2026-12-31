{{--
    グッズの登録・編集で共通のフォーム
    使い方： @include('admin.goods.form', ['goods' => $goods, ...])
      $goods が新しい（まだ保存していない）なら登録、保存済みなら編集
    入力ミスがあったときは、old() で入力した内容を戻す（画像だけはブラウザの決まりで戻せないので、もう一度選んでもらう）
--}}
@php
    $isEdit = $goods->exists;
    // メンバー：全員集合は member_id が NULL。プルダウンでは 'group' という値で表す
    $memberValue = old('member', $isEdit ? ($goods->member_id ?? \App\Models\Goods::MEMBER_GROUP) : '');
@endphp

<style>
    .admin-form { display: grid; gap: 20px; max-width: 560px; }
    .admin-field label, .admin-field .admin-label { display: flex; align-items: center; gap: 6px; font-weight: bold; margin-bottom: 6px; }
    .admin-required { font-size: 11px; font-weight: bold; color: #fff; background: rgb(var(--color-brand)); padding: 1px 6px; border-radius: 4px; }
    .admin-optional { font-size: 11px; color: #6b7280; border: 1px solid #d1d5db; padding: 0 6px; border-radius: 4px; }
    .admin-input { width: 100%; min-height: 44px; border: 1px solid #d1d5db; border-radius: 8px; padding: 8px 12px; }
    .admin-input[aria-invalid="true"] { border-color: #dc2626; }
    .admin-error { color: #dc2626; font-size: 14px; margin-top: 4px; }
    .admin-hint { color: #6b7280; font-size: 13px; margin-top: 4px; }
    .admin-preview { width: 160px; aspect-ratio: 1 / 1; object-fit: cover; border-radius: 8px; border: 1px solid #e5e7eb; margin-top: 8px; display: block; }
    .admin-preview[hidden] { display: none; }   /* 画像を選ぶまでは出さない（display: block より優先する） */
</style>

<form method="POST" action="{{ $isEdit ? route('admin.goods.update', $goods) : route('admin.goods.store') }}"
      enctype="multipart/form-data" class="admin-form" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    {{-- グッズ名 --}}
    <div class="admin-field">
        <label for="name">グッズ名 <span class="admin-required">必須</span></label>
        <input type="text" id="name" name="name" value="{{ old('name', $goods->name) }}" maxlength="100"
               class="admin-input" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<p id="name-error" class="admin-error">{{ $message }}</p>@enderror
    </div>

    {{-- 種類（選択肢は DB の categories から） --}}
    <div class="admin-field">
        <label for="category_id">種類 <span class="admin-required">必須</span></label>
        <select id="category_id" name="category_id" class="admin-input"
                @error('category_id') aria-invalid="true" aria-describedby="category_id-error" @enderror>
            <option value="">選んでください</option>
            @foreach ($categories as $category)
                <option value="{{ $category->id }}" @selected((string) old('category_id', $goods->category_id) === (string) $category->id)>{{ $category->name }}</option>
            @endforeach
        </select>
        @error('category_id')<p id="category_id-error" class="admin-error">{{ $message }}</p>@enderror
    </div>

    {{-- メンバー（DB の members ＋ 全員集合） --}}
    <div class="admin-field">
        <label for="member">メンバー <span class="admin-required">必須</span></label>
        <select id="member" name="member" class="admin-input"
                @error('member') aria-invalid="true" aria-describedby="member-error" @enderror>
            <option value="">選んでください</option>
            @foreach ($members as $member)
                <option value="{{ $member->id }}" @selected((string) $memberValue === (string) $member->id)>{{ $member->name }}</option>
            @endforeach
            <option value="{{ \App\Models\Goods::MEMBER_GROUP }}" @selected($memberValue === \App\Models\Goods::MEMBER_GROUP)>全員集合</option>
        </select>
        @error('member')<p id="member-error" class="admin-error">{{ $message }}</p>@enderror
    </div>

    {{-- シリーズ（選択肢は DB の series から） --}}
    <div class="admin-field">
        <label for="series_id">シリーズ <span class="admin-required">必須</span></label>
        <select id="series_id" name="series_id" class="admin-input"
                @error('series_id') aria-invalid="true" aria-describedby="series_id-error" @enderror>
            <option value="">選んでください</option>
            @foreach ($seriesList as $item)
                <option value="{{ $item->id }}" @selected((string) old('series_id', $goods->series_id) === (string) $item->id)>{{ $item->name }}</option>
            @endforeach
        </select>
        @error('series_id')<p id="series_id-error" class="admin-error">{{ $message }}</p>@enderror
        <p class="admin-hint">新しいシリーズは <a href="{{ route('admin.series.create') }}" class="admin-link">シリーズの登録</a> から追加できます</p>
    </div>

    {{-- 発売日（未定のことがあるので任意） --}}
    <div class="admin-field">
        <label for="release_date">発売日 <span class="admin-optional">任意</span></label>
        <input type="date" id="release_date" name="release_date" value="{{ old('release_date', $goods->release_date) }}"
               class="admin-input" style="max-width: 220px;"
               @error('release_date') aria-invalid="true" aria-describedby="release_date-error" @enderror>
        @error('release_date')<p id="release_date-error" class="admin-error">{{ $message }}</p>@enderror
        <p class="admin-hint">未定なら空のままにしてください</p>
    </div>

    {{-- 画像（登録は必須。編集で選ばなければ今の画像のまま） --}}
    <div class="admin-field">
        <label for="image">画像
            @if ($isEdit) <span class="admin-optional">変えるときだけ</span> @else <span class="admin-required">必須</span> @endif
        </label>
        <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
               @error('image') aria-invalid="true" aria-describedby="image-error" @enderror>
        @error('image')<p id="image-error" class="admin-error">{{ $message }}</p>@enderror
        <p class="admin-hint">jpg・png・webp、5MBまで</p>
        @if ($errors->any() && ! $errors->has('image') && ! $isEdit)
            <p class="admin-hint">入力ミスがあったため、画像はもう一度選んでください</p>
        @endif

        {{-- プレビュー：編集なら今の画像。ファイルを選ぶと、その場で選んだ画像に変わる --}}
        <img id="image-preview" class="admin-preview" alt="画像のプレビュー"
             src="{{ $isEdit && $goods->image_path ? Storage::url($goods->image_path) : '' }}"
             @if (! ($isEdit && $goods->image_path)) hidden @endif>
    </div>

    {{-- ボタン --}}
    <div style="display: flex; flex-wrap: wrap; gap: 12px;">
        @if ($isEdit)
            <button type="submit" class="admin-btn admin-btn-primary">更新する</button>
        @else
            <button type="submit" name="action" value="save" class="admin-btn admin-btn-primary">登録する</button>
            {{-- 種類・シリーズ・発売日を残して、続けて次のグッズを登録する --}}
            <button type="submit" name="action" value="continue" class="admin-btn admin-btn-secondary">続けて登録する</button>
        @endif
        <a href="{{ route('admin.goods.index') }}" class="admin-btn" style="color: #4b5563;">キャンセル</a>
    </div>
</form>

<script>
    // 画像を選んだら、その場でプレビューを出す（サーバーにはまだ送らない）
    (() => {
        const input = document.getElementById('image');
        const preview = document.getElementById('image-preview');
        const original = preview.getAttribute('src');   // 編集のときの今の画像
        let objectUrl = null;

        input.addEventListener('change', () => {
            if (objectUrl) URL.revokeObjectURL(objectUrl);
            const file = input.files[0];

            if (file) {
                objectUrl = URL.createObjectURL(file);
                preview.src = objectUrl;
                preview.hidden = false;
            } else {
                // 選ぶのをやめたら、元に戻す
                objectUrl = null;
                preview.src = original;
                preview.hidden = !original;
            }
        });
    })();
</script>
