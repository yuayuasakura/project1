{{--
    管理画面の上に出す部品：「管理画面」の見出し、グッズ／シリーズの切り替え、登録・更新のお知らせ
    使い方： @include('admin.partials.header', ['current' => 'goods'])   … current は goods か series
--}}
<style>
    .admin-tabs { display: flex; gap: 4px; border-bottom: 1px solid #e5e7eb; margin-bottom: 20px; }
    .admin-tabs a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 16px; color: #4b5563; }
    .admin-tabs a:hover { color: rgb(var(--color-brand-dark)); }
    .admin-tabs a[aria-current="page"] { color: rgb(var(--color-brand)); font-weight: bold; box-shadow: inset 0 -2px 0 rgb(var(--color-accent)); }

    /* 管理画面で共通のボタン */
    .admin-btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; padding: 0 20px;
                 border-radius: 8px; font-weight: bold; font-size: 15px; border: 1px solid transparent; cursor: pointer;
                 white-space: nowrap; flex-shrink: 0; }
    .admin-btn-primary { background: rgb(var(--color-brand)); color: #fff; }
    .admin-btn-primary:hover { background: rgb(var(--color-brand-dark)); }
    .admin-btn-secondary { background: #fff; color: rgb(var(--color-brand)); border-color: rgb(var(--color-brand)); }
    .admin-btn-secondary:hover { background: rgb(var(--color-brand-light)); color: rgb(var(--color-brand-dark)); }
    .admin-link { color: rgb(var(--color-brand)); }
    .admin-link:hover { color: rgb(var(--color-brand-dark)); text-decoration: underline; }
</style>

<p style="font-size: 13px; color: #6b7280; margin-bottom: 4px;">管理画面</p>
<nav class="admin-tabs" aria-label="管理画面のメニュー">
    <a href="{{ route('admin.goods.index') }}" @if ($current === 'goods') aria-current="page" @endif>グッズ</a>
    <a href="{{ route('admin.series.index') }}" @if ($current === 'series') aria-current="page" @endif>シリーズ</a>
</nav>

{{-- 登録・更新したあとのお知らせ --}}
@if (session('status'))
    <p role="status" style="margin-bottom: 16px; padding: 12px; border-radius: 8px; background: #f0fdf4; color: #166534; font-size: 14px;">
        {{ session('status') }}
    </p>
@endif
