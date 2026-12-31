@php
    // 管理方法（所持状況をまだ登録していなければ「未選択」）
    $collectType = $userGoods->collect_type ?? \App\Models\UserGoods::TYPE_NONE;
    // 下のメニューで太字にする項目：1つでいい → 各１／回収 → 回収／未選択 → なし
    $active = ['one' => 'goods', 'collect' => 'collections'][$collectType] ?? '';
@endphp
<x-main-layout :title="$goods->name" :active="$active">

    {{-- 一覧に戻る --}}
    <a href="{{ url()->previous() === url()->current() ? route('goods.index') : url()->previous() }}"
       class="text-brand hover:text-brand-dark" style="display: inline-block; font-size: 14px; margin-bottom: 12px;">← 戻る</a>

    {{-- スマホでは縦に1列、パソコンでは「画像｜情報」の左右2列 --}}
    <div class="detail-layout">
    <div>
    {{-- グッズの画像（横幅いっぱいの正方形） --}}
    @if ($goods->image_path)
        <img src="{{ Storage::url($goods->image_path) }}" alt="{{ $goods->name }}"
             style="width: 100%; aspect-ratio: 1 / 1; object-fit: cover; border-radius: 12px; border: 1px solid #ddd;">
    @else
        <div style="width: 100%; aspect-ratio: 1 / 1; background: #eee; border-radius: 12px;"></div>
    @endif
    </div>

    <div>

    {{-- グッズ名 --}}
    <h1 style="font-size: 20px; font-weight: bold; margin: 16px 0 12px;">{{ $goods->name }}</h1>

    {{-- グッズの情報 --}}
    <dl style="display: grid; grid-template-columns: 6em 1fr; row-gap: 8px; font-size: 14px; padding: 12px 0; border-top: 1px solid #eee; border-bottom: 1px solid #eee;">
        <dt style="color: #888;">メンバー</dt><dd>{{ $goods->member->name ?? '集合' }}</dd>
        <dt style="color: #888;">種類</dt><dd>{{ $goods->category->name }}</dd>
        <dt style="color: #888;">シリーズ</dt><dd>{{ $goods->series->name ?? 'なし' }}</dd>
        <dt style="color: #888;">発売日</dt><dd>{{ $goods->release_date ?? '不明' }}</dd>
    </dl>

    {{-- 所持数（＋／−で更新） --}}
    <section style="margin-top: 20px;">
        <h2 style="font-weight: bold; margin-bottom: 8px;">所持数</h2>
        <div id="quantity-box" data-url="{{ route('user-goods.quantity', $goods) }}"
             style="display: flex; align-items: center; justify-content: center; gap: 24px;">
            <button type="button" data-delta="-1" aria-label="1つ減らす"
                    style="width: 48px; height: 48px; border: 1px solid #ccc; border-radius: 50%; font-size: 22px;">−</button>
            <span id="quantity" style="font-size: 28px; font-weight: bold; min-width: 2em; text-align: center;">{{ $userGoods->quantity ?? 0 }}</span>
            <button type="button" data-delta="1" aria-label="1つ増やす"
                    style="width: 48px; height: 48px; border: 1px solid #ccc; border-radius: 50%; font-size: 22px;">＋</button>
        </div>
    </section>

    {{-- 管理方法 --}}
    <section style="margin-top: 20px;">
        <label for="collect-type" style="display: block; font-weight: bold; margin-bottom: 8px;">管理方法</label>
        <select id="collect-type" data-url="{{ route('user-goods.collect-type', $goods) }}"
                style="width: 100%; border: 1px solid #ccc; border-radius: 8px; padding: 8px 12px;">
            @foreach (\App\Models\UserGoods::TYPE_LABELS as $value => $label)
                <option value="{{ $value }}" @selected($collectType === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </section>

    {{-- 目標回収個数と回収率（管理方法が「回収」のときだけ表示） --}}
    @php
        $targetQuantity = $userGoods->target_quantity ?? null;
        $collectRate = $userGoods?->collectRate();
    @endphp
    <section id="target-box" data-url="{{ route('user-goods.target-quantity', $goods) }}"
             style="margin-top: 20px; {{ $collectType === \App\Models\UserGoods::TYPE_COLLECT ? '' : 'display: none;' }}">
        <label for="target-quantity" style="display: block; font-weight: bold; margin-bottom: 8px;">目標回収個数</label>
        <div style="display: flex; align-items: center; gap: 8px;">
            <input type="number" id="target-quantity" inputmode="numeric" min="1" max="{{ \App\Models\UserGoods::TARGET_MAX }}"
                   value="{{ $targetQuantity }}" placeholder="未設定"
                   style="width: 8em; border: 1px solid #ccc; border-radius: 8px; padding: 8px 12px;">
            <span>個</span>
        </div>

        {{-- 回収率のバー --}}
        <div style="margin-top: 12px;">
            <div style="display: flex; justify-content: space-between; font-size: 14px; margin-bottom: 4px;">
                <span>回収率</span>
                <span id="collect-rate-text">
                    @if ($collectRate !== null)
                        {{ $userGoods->quantity }} / {{ $targetQuantity }}個（{{ $collectRate }}%）
                    @else
                        目標を入れると表示されます
                    @endif
                </span>
            </div>
            <div role="progressbar" id="collect-rate-bar" aria-label="回収率"
                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $collectRate ?? 0 }}"
                 style="height: 10px; background: #eee; border-radius: 9999px; overflow: hidden;">
                <div id="collect-rate-fill" style="height: 100%; width: {{ $collectRate ?? 0 }}%; background: rgb(var(--color-brand)); transition: width 0.2s;"></div>
            </div>
        </div>
    </section>

    <p id="error" style="color: #dc2626; font-size: 14px; margin-top: 12px;"></p>
    </div>
    </div>

    {{-- 欲しい！ボタン（中身の右下に固定。スマホでは下のメニューの上） --}}
    <button type="button" id="wish-button"
            data-url="{{ route('wishes.toggle', $goods) }}"
            aria-label="{{ $wished ? '欲しい！から外す' : '欲しい！に追加' }}"
            aria-pressed="{{ $wished ? 'true' : 'false' }}"
            class="app-fab"
            style="width: var(--fab-size); height: var(--fab-size);
                   border-radius: 50%; border: none; background: #fff;
                   box-shadow: 0 2px 8px rgba(0,0,0,0.25);
                   display: flex; align-items: center; justify-content: center;
                   cursor: pointer;">
        <svg width="30" height="30" viewBox="0 0 24 24" aria-hidden="true">
            <path id="wish-heart"
                  d="M12 21s-7.5-4.6-9.5-9.2C1.2 8.6 3.2 5 6.6 5c2 0 3.4 1.1 4.4 2.5C12 6.1 13.4 5 15.4 5c3.4 0 5.4 3.6 4.1 6.8C19.5 16.4 12 21 12 21z"
                  stroke="#e0457b" stroke-width="2"
                  fill="{{ $wished ? '#e0457b' : 'none' }}"/>
        </svg>
    </button>

    <x-slot name="scripts">
<script>
    // レイアウトの <meta> に入っている CSRF トークンを読む
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const errorText = document.getElementById('error');

    // サーバーに PATCH で送って、JSON を受け取る
    async function send(url, body) {
        const res = await fetch(url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',   // ← エラーも JSON で返してもらうため
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify(body),
        });

        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message ?? '保存できませんでした');
        }
        return data;
    }

    // ＋／− ボタン
    const box = document.getElementById('quantity-box');
    const quantityText = document.getElementById('quantity');

    box.querySelectorAll('button').forEach((button) => {
        button.addEventListener('click', async () => {
            const next = Number(quantityText.textContent) + Number(button.dataset.delta);
            if (next < 0) return;   // 0 未満にはしない

            try {
                const data = await send(box.dataset.url, { quantity: next });
                quantityText.textContent = data.quantity;   // 返ってきた数字で書き換える
                showRate(data);                             // 所持数が変わると回収率も変わる
                errorText.textContent = '';
            } catch (e) {
                errorText.textContent = e.message;
            }
        });
    });

    // 管理方法（未選択／1つでいい／回収）の切り替え
    const select = document.getElementById('collect-type');

    select.addEventListener('change', async () => {
        try {
            const data = await send(select.dataset.url, { collect_type: select.value });
            // 「回収」のときだけ、目標回収個数と回収率を出す
            targetBox.style.display = data.collect_type === 'collect' ? '' : 'none';
            showRate(data);
            errorText.textContent = '';
        } catch (e) {
            errorText.textContent = e.message;
        }
    });

    // 目標回収個数（入力して確定したら保存。空欄にすると未設定に戻す）
    const targetBox = document.getElementById('target-box');
    const targetInput = document.getElementById('target-quantity');
    const rateText = document.getElementById('collect-rate-text');
    const rateBar = document.getElementById('collect-rate-bar');
    const rateFill = document.getElementById('collect-rate-fill');

    targetInput.addEventListener('change', async () => {
        const value = targetInput.value === '' ? null : Number(targetInput.value);
        try {
            const data = await send(targetBox.dataset.url, { target_quantity: value });
            targetInput.value = data.target_quantity ?? '';
            showRate(data);
            errorText.textContent = '';
        } catch (e) {
            errorText.textContent = e.message;
        }
    });

    // サーバーから返ってきた JSON で、回収率の表示を書き換える
    function showRate(data) {
        const rate = data.collect_rate;   // 目標が未設定なら null
        rateText.textContent = rate === null
            ? '目標を入れると表示されます'
            : `${data.quantity} / ${data.target_quantity}個（${rate}%）`;
        rateFill.style.width = `${rate ?? 0}%`;
        rateBar.setAttribute('aria-valuenow', rate ?? 0);
    }
        // 欲しい！ボタン
    const wishButton = document.getElementById('wish-button');
    const wishHeart = document.getElementById('wish-heart');

    wishButton.addEventListener('click', async () => {
        try {
            const res = await fetch(wishButton.dataset.url, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': token,
                },
            });
            if (!res.ok) throw new Error('欲しい！に追加できませんでした');

            const data = await res.json();

            // 返ってきた状態に合わせて、ハートを塗る・塗らない
            wishHeart.setAttribute('fill', data.wished ? '#e0457b' : 'none');
            wishButton.setAttribute('aria-pressed', data.wished ? 'true' : 'false');
            wishButton.setAttribute('aria-label', data.wished ? '欲しい！から外す' : '欲しい！に追加');
            errorText.textContent = '';
        } catch (e) {
            errorText.textContent = e.message;
        }
    });
</script>
    </x-slot>
</x-main-layout>
