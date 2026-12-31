<x-main-layout title="シリーズの管理">
    @include('admin.partials.header', ['current' => 'series'])

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 12px;">
        <h1 style="font-size: 18px; font-weight: bold;">シリーズ一覧（{{ $seriesList->count() }}件）</h1>
        <a href="{{ route('admin.series.create') }}" class="admin-btn admin-btn-primary">＋ シリーズを登録</a>
    </div>

    @if ($seriesList->isEmpty())
        <p style="font-size: 14px; color: #6b7280;">シリーズはまだありません</p>
    @else
        <ul style="border-top: 1px solid #e5e7eb; max-width: 720px;">
            @foreach ($seriesList as $item)
                <li style="display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 8px 4px; border-bottom: 1px solid #e5e7eb;">
                    <span style="min-width: 0;">
                        <span style="font-weight: bold;">{{ $item->name }}</span>
                        <span style="font-size: 13px; color: #6b7280; margin-left: 8px;">グッズ {{ $item->goods_count }}件</span>
                    </span>
                    <a href="{{ route('admin.series.edit', $item) }}" class="admin-btn admin-btn-secondary"
                       style="min-height: 36px; padding: 0 14px; font-size: 14px; flex-shrink: 0;"
                       aria-label="{{ $item->name }}を編集">編集</a>
                </li>
            @endforeach
        </ul>
    @endif
</x-main-layout>
