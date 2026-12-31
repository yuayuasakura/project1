<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GoodsRequest;
use App\Models\Category;
use App\Models\Goods;
use App\Models\Member;
use App\Models\Series;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// 管理画面：グッズの一覧・登録・編集（削除はユーザーの回収データに影響するので作らない）
class GoodsController extends Controller
{
    // 「続けて登録する」のときに、次の登録画面へ残しておく項目
    private const KEEP_ON_CONTINUE = ['category_id', 'series_id', 'release_date'];

    public function index()
    {
        $goods = Goods::with(['member', 'category', 'series'])
            ->orderByDesc('id')   // 新しく登録したものが上
            ->paginate(20);

        return view('admin.goods.index', compact('goods'));
    }

    public function create()
    {
        return view('admin.goods.create', ['goods' => new Goods()] + $this->options());
    }

    public function store(GoodsRequest $request)
    {
        $goods = new Goods();
        $this->fill($goods, $request);
        $goods->image_path = $this->saveImage($request->file('image'));
        $goods->save();

        $message = "「{$goods->name}」を登録しました。";

        // 「続けて登録する」：種類・シリーズ・発売日だけ残して、登録画面に戻る
        if ($request->input('action') === 'continue') {
            return redirect()->route('admin.goods.create')
                ->withInput($request->only(self::KEEP_ON_CONTINUE))
                ->with('status', $message . '続けて登録できます。');
        }

        return redirect()->route('admin.goods.index')->with('status', $message);
    }

    public function edit(Goods $goods)
    {
        return view('admin.goods.edit', ['goods' => $goods] + $this->options());
    }

    public function update(GoodsRequest $request, Goods $goods)
    {
        $this->fill($goods, $request);

        // 画像を選んだときだけ差し替える（選ばなければ今の画像のまま）
        $oldPath = null;
        if ($request->hasFile('image')) {
            $oldPath = $goods->image_path;
            $goods->image_path = $this->saveImage($request->file('image'));
        }
        $goods->save();

        // 古い画像ファイルは、ほかのグッズが使っていなければ消す
        if ($oldPath && ! Goods::where('image_path', $oldPath)->exists()) {
            Storage::disk(self::disk())->delete($oldPath);
        }

        return redirect()->route('admin.goods.index')->with('status', "「{$goods->name}」を更新しました。");
    }

    /**
     * 画像を保存するディスク
     * 表示は Storage::url()（標準のディスク）で作るので、標準のディスクに保存する。
     * ただし標準が非公開の local のときは、今の画像と同じ public（storage/app/public）に保存する
     */
    public static function disk(): string
    {
        $default = config('filesystems.default');

        return $default === 'local' ? 'public' : $default;
    }

    // 画像を goods/ に、重ならないランダムな名前で保存して、パスを返す
    private function saveImage(UploadedFile $file): string
    {
        return $file->store('goods', self::disk());
    }

    // フォームの値をグッズに入れる（画像以外）
    private function fill(Goods $goods, GoodsRequest $request): void
    {
        $data = $request->validated();

        $goods->name         = $data['name'];
        $goods->category_id  = $data['category_id'];
        $goods->member_id    = $data['member'] === Goods::MEMBER_GROUP ? null : $data['member'];   // 全員集合は NULL
        $goods->series_id    = $data['series_id'];
        $goods->release_date = $data['release_date'] ?? null;
    }

    // プルダウンの選択肢（コードに直接書かず、DB から取る）
    private function options(): array
    {
        return [
            'categories' => Category::orderBy('id')->get(),
            'members'    => Member::orderBy('display_order')->get(),
            'seriesList' => Series::orderBy('id')->get(),
        ];
    }
}
