<x-main-layout title="グッズの管理">
    @include('admin.partials.header', ['current' => 'goods'])

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; gap: 12px;">
        <h1 style="font-size: 18px; font-weight: bold;">グッズ一覧（{{ $goods->total() }}件）</h1>
        <a href="{{ route('admin.goods.create') }}" class="admin-btn admin-btn-primary">＋ グッズを登録</a>
    </div>

    @if ($goods->isEmpty())
        <p style="font-size: 14px; color: #6b7280;">グッズはまだありません</p>
    @else
        {{-- スマホでは横にスクロールして見る --}}
        <div style="overflow-x: auto;">
            <table style="width: 100%; min-width: 720px; border-collapse: collapse; font-size: 14px;">
                <thead>
                    <tr style="text-align: left; color: #6b7280; border-bottom: 1px solid #e5e7eb;">
                        <th style="padding: 8px; width: 72px;">画像</th>
                        <th style="padding: 8px;">名前</th>
                        <th style="padding: 8px;">種類</th>
                        <th style="padding: 8px;">メンバー</th>
                        <th style="padding: 8px;">シリーズ</th>
                        <th style="padding: 8px;">発売日</th>
                        <th style="padding: 8px;"><span class="sr-only">操作</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($goods as $item)
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            <td style="padding: 8px;">
                                @if ($item->image_path)
                                    <img src="{{ Storage::url($item->image_path) }}" alt=""
                                         style="width: 56px; height: 56px; object-fit: cover; border-radius: 6px; border: 1px solid #e5e7eb;">
                                @else
                                    <div style="width: 56px; height: 56px; background: #eee; border-radius: 6px;"></div>
                                @endif
                            </td>
                            <td style="padding: 8px; font-weight: bold;">{{ $item->name }}</td>
                            <td style="padding: 8px;">{{ $item->category->name }}</td>
                            <td style="padding: 8px;">{{ $item->member->name ?? '全員集合' }}</td>
                            <td style="padding: 8px;">{{ $item->series->name ?? 'なし' }}</td>
                            <td style="padding: 8px; white-space: nowrap;">{{ $item->release_date ?? '未定' }}</td>
                            <td style="padding: 8px; text-align: right;">
                                <a href="{{ route('admin.goods.edit', $item) }}" class="admin-btn admin-btn-secondary"
                                   style="min-height: 36px; padding: 0 14px; font-size: 14px;"
                                   aria-label="{{ $item->name }}を編集">編集</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- ページ送り（20件ずつ） --}}
        @if ($goods->hasPages())
            <nav aria-label="ページ" style="display: flex; justify-content: center; align-items: center; gap: 16px; margin-top: 16px; font-size: 14px;">
                @if ($goods->previousPageUrl())
                    <a href="{{ $goods->previousPageUrl() }}" class="admin-link" style="min-height: 44px; display: inline-flex; align-items: center;">‹ 前へ</a>
                @endif
                <span>{{ $goods->currentPage() }} / {{ $goods->lastPage() }}</span>
                @if ($goods->nextPageUrl())
                    <a href="{{ $goods->nextPageUrl() }}" class="admin-link" style="min-height: 44px; display: inline-flex; align-items: center;">次へ ›</a>
                @endif
            </nav>
        @endif
    @endif
</x-main-layout>
