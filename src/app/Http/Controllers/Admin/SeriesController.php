<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SeriesRequest;
use App\Models\Series;

// 管理画面：シリーズの一覧・登録・編集（削除はグッズに影響するので作らない）
class SeriesController extends Controller
{
    public function index()
    {
        $seriesList = Series::withCount('goods')->orderByDesc('id')->get();

        return view('admin.series.index', compact('seriesList'));
    }

    public function create()
    {
        return view('admin.series.create', ['series' => new Series()]);
    }

    public function store(SeriesRequest $request)
    {
        $series = new Series();
        $series->name = $request->validated('name');
        $series->save();

        return redirect()->route('admin.series.index')->with('status', "「{$series->name}」を登録しました。");
    }

    public function edit(Series $series)
    {
        return view('admin.series.edit', compact('series'));
    }

    public function update(SeriesRequest $request, Series $series)
    {
        $series->name = $request->validated('name');
        $series->save();

        return redirect()->route('admin.series.index')->with('status', "「{$series->name}」を更新しました。");
    }
}
