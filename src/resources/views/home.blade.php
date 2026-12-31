<x-main-layout title="トップページ" active="home">

    {{--
        トップページ。上から「検索 → 回収状況 → メンバー → 種類 → シリーズ」
        大事なものほど大きく：回収状況（グッズごとの画像カード）＞ メンバー（大きい顔のカード）＞ 種類・シリーズ（小さいボタン・横長の帯）
        パソコンでは、上の段を「回収状況・種類（左 1/3）｜メンバー（右 2/3）」に並べる
    --}}
    <style>
        .home-section-title { font-weight: bold; margin-bottom: 12px; }

        /* 上の段：スマホは縦に並べる／パソコンは左右に並べる */
        /* スマホ：回収状況 → メンバー → 種類 の順に縦に並べる（HTML の順番どおり）
           パソコン：左の列に「回収状況」と、そのすぐ下に「種類」。右の列に「メンバー」 */
        .home-top { display: grid; gap: 32px; margin-bottom: 32px; }
        html[data-view="pc"] .home-top { grid-template-columns: minmax(0, 1fr) minmax(0, 2fr); grid-template-rows: auto 1fr;
                                         grid-template-areas: "collect members" "categories members"; gap: 32px 40px; }
        html[data-view="pc"] .home-top-collect    { grid-area: collect; }
        html[data-view="pc"] .home-top-members    { grid-area: members; }
        html[data-view="pc"] .home-top-categories { grid-area: categories; }
        /* 画面の幅が 1024px 以上のパソコン表示では、左右をほぼ半分ずつにする（種類のボタン3つが1列に収まる幅） */
        @media (min-width: 1024px) {
            html[data-view="pc"] .home-top { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        }

        /* 回収状況：回収中のグッズを1つずつ、正方形の画像カードで横に3つ並べる（グッズ画像が主役） */
        .home-collect-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; }
        .home-collect-link { display: inline-flex; align-items: center; min-height: 44px; font-size: 14px; color: rgb(var(--color-brand)); }
        /* パソコン表示：右の「メンバー」と見出しの高さ・カードの上端をそろえる
           リンクは押しやすい高さ（44px）のまま、上下にはみ出させて、見出しの行を高くしない */
        html[data-view="pc"] .home-collect-head { margin-bottom: 12px; }
        html[data-view="pc"] .home-collect-link { margin: -10px 0; }
        /* いつも3列。1〜2件のときもカードの大きさは変えず、左から並べる */
        .home-collect-list { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .home-collect-card { display: block; min-width: 0; }
        .home-collect-thumb { position: relative; aspect-ratio: 1 / 1; border-radius: 10px; overflow: hidden; background: #eee; }
        .home-collect-thumb > img { width: 100%; height: 100%; object-fit: cover; display: block; }
        /* 画像がないとき：種類のアイコンを真ん中に出す */
        .home-collect-icon { position: absolute; top: 50%; left: 50%; width: 56%; aspect-ratio: 1 / 1; transform: translate(-50%, -50%);
                             border-radius: 50%; overflow: hidden; }
        .home-collect-icon img { width: 100%; height: 100%; object-fit: cover; transform: scale(1.3); }
        /* 未達成：画像全体に黒の半透明を重ねて、中央に白い太字の数字（白い画像の上でも読める 55%） */
        .home-collect-overlay { position: absolute; inset: 0; background: rgba(0, 0, 0, 0.55); color: #fff; font-weight: bold;
                                display: flex; align-items: center; justify-content: center; white-space: nowrap; line-height: 1; }
        .home-collect-owned { font-size: 32px; }
        .home-collect-target { font-size: 15px; margin-left: 2px; }
        .home-collect-overlay.is-long .home-collect-owned { font-size: 22px; }   /* 桁が多いときははみ出さないように小さく */
        .home-collect-overlay.is-long .home-collect-target { font-size: 12px; }
        /* 達成：暗くしない。左上に「達成」、下の真ん中に小さく数字 */
        .home-collect-done { position: absolute; top: 6px; left: 6px; background: #16a34a; color: #fff;
                             font-size: 11px; font-weight: bold; padding: 2px 6px; border-radius: 4px; }
        .home-collect-pill { position: absolute; bottom: 6px; left: 50%; transform: translateX(-50%); white-space: nowrap;
                             background: rgba(0, 0, 0, 0.7); color: #fff; font-weight: bold; font-size: 11px;
                             padding: 2px 8px; border-radius: 9999px; }
        .home-collect-pill b { font-size: 14px; }
        /* 画像の下：「メンバー名＋種類」と「シリーズ名」（長いときは … で省略） */
        .home-collect-card p { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .home-collect-name { font-size: 12px; margin-top: 4px; }
        .home-collect-series { font-size: 11px; color: #6b7280; }
        .home-collect-empty { font-size: 14px; color: #4b5563; padding: 16px 0; }
        .home-collect-empty a { display: inline-flex; align-items: center; min-height: 44px; color: rgb(var(--color-brand)); }
        .home-collect-link:hover, .home-collect-empty a:hover { color: rgb(var(--color-brand-dark)); }

        /* メンバー：3人を横に3つ、その下に「全員集合」の横長カード */
        .home-members { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; }
        html[data-view="pc"] .home-members { gap: 16px; }
        .home-member img, .home-member .home-noimage { width: 100%; aspect-ratio: 1 / 1; object-fit: cover; border-radius: 12px; display: block; }
        .home-member p { font-size: 15px; font-weight: bold; text-align: center; margin-top: 6px; }
        .home-group { display: flex; align-items: center; gap: 12px; margin-top: 12px; padding-right: 12px;
                      border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
        .home-group img { width: 88px; aspect-ratio: 1 / 1; object-fit: cover; flex-shrink: 0; }
        html[data-view="pc"] .home-group img { width: 104px; }
        .home-group-text { flex: 1; min-width: 0; }
        .home-group-text b { display: block; font-size: 15px; }
        .home-group-text span { font-size: 13px; color: #6b7280; }

        /* 種類：小さいアイコン＋文字のボタンを横に並べる（入らなければ折り返す） */
        .home-categories { display: flex; flex-wrap: wrap; gap: 8px; }
        .home-category { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 6px 16px 6px 6px;
                         border: 1px solid #e5e7eb; border-radius: 9999px; font-size: 14px; }
        .home-category:hover, .home-group:hover, .home-banner:hover { background-color: #f9fafb; }
        /* 種類の画像は、ピンクの背景に白い丸。白い丸の大きさは画像ごとに違う（缶バッジ・アクキーは約68%、アクスタは約79%）ので、
           拡大して3つとも白い丸の内側だけを見せ、丸い枠は CSS で同じピンク（画像の背景色）を付ける → 枠も大きさもそろう */
        .home-category-icon { width: 32px; height: 32px; border-radius: 50%; overflow: hidden; flex-shrink: 0;
                              border: 2px solid #f9d0d2; background: #fff; }
        .home-category-icon img { width: 100%; height: 100%; object-fit: cover; transform: scale(1.55); }

        /* シリーズ：横長のバナー（パソコンは2列） */
        .home-banners { display: grid; gap: 12px; }
        html[data-view="pc"] .home-banners { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .home-banner { display: flex; align-items: center; gap: 16px; min-height: 80px; padding-right: 12px;
                       border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; }
        .home-banner img { width: 80px; height: 80px; object-fit: cover; flex-shrink: 0; }
        .home-banner-name { flex: 1; min-width: 0; font-size: 16px; font-weight: bold; }
        /* 画像がないシリーズは、背景色＋シリーズ名 */
        .home-banner.is-noimage { background: rgb(var(--color-brand-light)); padding-left: 20px; }
        .home-banner.is-noimage:hover { background: rgb(var(--color-brand) / 0.12); }

        .home-noimage { background: #eee; }
        .home-chevron { flex-shrink: 0; }
    </style>

    {{-- 検索：グッズ一覧の画面に keyword を送る --}}
    <form method="GET" action="{{ route('goods.index') }}" class="flex mb-6">
        <input type="text" name="keyword" placeholder="グッズ名で検索" aria-label="グッズ名で検索"
               class="flex-1 border rounded-l px-3 py-2">
        <button type="submit" class="bg-brand hover:bg-brand-dark text-white px-4 rounded-r">検索</button>
    </form>

    <div class="home-top">
        {{--
            回収状況（いちばん目立たせる）：回収中のグッズを1枚ずつ、画像カードで出す
            数字は所持数（quantity）／目標回収個数（target_quantity）をそのまま表示する。並び順は「未達成 → 達成済み」（HomeController）
        --}}
        <section class="home-top-collect" aria-labelledby="home-collect-title">
            <div class="home-collect-head">
                <h2 id="home-collect-title" style="font-weight: bold;">回収状況</h2>
                {{-- 件数は回収にしたグッズの全件（トップに出している3件だけではない） --}}
                <a href="{{ route('collections.index') }}" class="home-collect-link">一覧を見る（全{{ $collectingCount }}件） ›</a>
            </div>

            @if ($collecting->isEmpty())
                <p class="home-collect-empty">
                    回収中のグッズはありません<br>
                    <a href="{{ route('collections.index') }}">回収ページへ ›</a>
                </p>
            @else
                <ul class="home-collect-list">
                    @foreach ($collecting as $mine)
                        @php
                            $item     = $mine->goods;
                            $owned    = $mine->quantity;
                            $target   = $mine->target_quantity;   // null は目標未設定
                            $achieved = $mine->isAchieved();      // 目標より多く持っていても達成
                            // 読み上げ用の文（画面の「2/10」は読み上げない）
                            $spoken = $target
                                ? "{$target}個中{$owned}個、" . ($achieved ? '達成' : '未達成')
                                : "目標未設定、{$owned}個所持";
                        @endphp
                        <li style="min-width: 0;">
                            {{-- グッズの詳細へ（グッズがなければ回収ページへ） --}}
                            <a href="{{ $item ? route('goods.show', $item) : route('collections.index') }}" class="home-collect-card">
                                <div class="home-collect-thumb">
                                    @if ($item?->image_path)
                                        <img src="{{ Storage::url($item->image_path) }}" alt="">
                                    @elseif ($item?->category?->image_path)
                                        {{-- 画像がないグッズは、種類のアイコンを代わりに出す --}}
                                        <span class="home-collect-icon">
                                            <img src="{{ Storage::url($item->category->image_path) }}" alt="">
                                        </span>
                                    @endif

                                    @if ($achieved)
                                        <span class="home-collect-done" aria-hidden="true">達成</span>
                                        <span class="home-collect-pill" aria-hidden="true"><b>{{ $owned }}</b>/{{ $target }}</span>
                                    @else
                                        <span class="home-collect-overlay {{ strlen($owned . ($target ?? '')) > 4 ? 'is-long' : '' }}" aria-hidden="true">
                                            <span><span class="home-collect-owned">{{ $owned }}</span><span class="home-collect-target">/{{ $target ?? 'ー' }}</span></span>
                                        </span>
                                    @endif
                                    <span class="sr-only">{{ $spoken }}</span>
                                </div>
                                <p class="home-collect-name">{{ $item?->member->name ?? '集合' }} {{ $item?->category?->name }}</p>
                                <p class="home-collect-series">{{ $item?->series->name ?? 'シリーズなし' }}</p>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- メンバー（2番目に目立たせる）。画像は元が正方形なので、正方形のまま出して顔を切らない --}}
        <section class="home-top-members" aria-labelledby="home-members-title">
            <h2 id="home-members-title" class="home-section-title">メンバー</h2>
            <div class="home-members">
                @foreach ($members as $member)
                    <a href="{{ route('goods.index', ['member' => $member->id]) }}" class="home-member">
                        @if ($member->image_path)
                            <img src="{{ Storage::url($member->image_path) }}" alt="">
                        @else
                            <div class="home-noimage"></div>
                        @endif
                        <p>{{ $member->name }}</p>
                    </a>
                @endforeach
            </div>

            {{-- 全員集合（集合柄のグッズ）：3人の下に横長のカード。集合絵は横長に切ると顔が切れるので、左に正方形で置く --}}
            <a href="{{ route('goods.index', ['member' => \App\Models\Goods::MEMBER_GROUP]) }}" class="home-group">
                <img src="{{ Storage::url(\App\Models\Goods::MEMBER_GROUP_IMAGE) }}" alt="">
                <span class="home-group-text">
                    <b>全員集合</b>
                    <span>集合柄のグッズ</span>
                </span>
                <svg class="home-chevron" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M9 6l6 6-6 6" stroke="#9ca3af" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </a>
        </section>

        {{-- 種類（控えめ）：小さいアイコン＋文字のボタン。パソコンでは回収状況のすぐ下（左の列）に置く --}}
        <section class="home-top-categories" aria-labelledby="home-categories-title">
            <h2 id="home-categories-title" class="home-section-title">種類</h2>
            <div class="home-categories">
                @foreach ($categories as $category)
                    <a href="{{ route('goods.index', ['category' => $category->id]) }}" class="home-category">
                        <span class="home-category-icon">
                            @if ($category->image_path)
                                <img src="{{ Storage::url($category->image_path) }}" alt="">
                            @endif
                        </span>
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </section>
    </div>

    {{-- シリーズ：横長のバナー。グッズの画像があれば使い、なければ背景色＋シリーズ名 --}}
    <section aria-labelledby="home-series-title" style="margin-bottom: 32px;">
        <h2 id="home-series-title" class="home-section-title">シリーズ</h2>
        @if ($series->isEmpty())
            <p style="font-size: 14px; color: #888;">シリーズはまだありません</p>
        @else
            <div class="home-banners">
                @foreach ($series as $item)
                    @php $image = $seriesImages[$item->id] ?? null; @endphp
                    <a href="{{ route('goods.index', ['series' => $item->id]) }}" class="home-banner {{ $image ? '' : 'is-noimage' }}">
                        @if ($image)
                            <img src="{{ Storage::url($image) }}" alt="">
                        @endif
                        <span class="home-banner-name">{{ $item->name }}</span>
                        <svg class="home-chevron" width="16" height="16" viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M9 6l6 6-6 6" stroke="#9ca3af" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                @endforeach
            </div>
        @endif
    </section>
</x-main-layout>
