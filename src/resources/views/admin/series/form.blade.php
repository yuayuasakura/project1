{{-- シリーズの登録・編集で共通のフォーム（$series が保存済みなら編集） --}}
@php $isEdit = $series->exists; @endphp

<form method="POST" action="{{ $isEdit ? route('admin.series.update', $series) : route('admin.series.store') }}"
      style="display: grid; gap: 20px; max-width: 560px;" novalidate>
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div>
        <label for="name" style="display: flex; align-items: center; gap: 6px; font-weight: bold; margin-bottom: 6px;">
            シリーズ名
            <span style="font-size: 11px; font-weight: bold; color: #fff; background: rgb(var(--color-brand)); padding: 1px 6px; border-radius: 4px;">必須</span>
        </label>
        <input type="text" id="name" name="name" value="{{ old('name', $series->name) }}" maxlength="100"
               placeholder="例：2026ツアーグッズ"
               style="width: 100%; min-height: 44px; border: 1px solid {{ $errors->has('name') ? '#dc2626' : '#d1d5db' }}; border-radius: 8px; padding: 8px 12px;"
               @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
        @error('name')<p id="name-error" style="color: #dc2626; font-size: 14px; margin-top: 4px;">{{ $message }}</p>@enderror
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 12px;">
        <button type="submit" class="admin-btn admin-btn-primary">{{ $isEdit ? '更新する' : '登録する' }}</button>
        <a href="{{ route('admin.series.index') }}" class="admin-btn" style="color: #4b5563;">キャンセル</a>
    </div>
</form>
