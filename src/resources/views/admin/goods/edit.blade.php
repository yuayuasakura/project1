<x-main-layout title="グッズの編集">
    @include('admin.partials.header', ['current' => 'goods'])
    <h1 style="font-size: 18px; font-weight: bold; margin-bottom: 16px;">グッズの編集</h1>
    @include('admin.goods.form')
</x-main-layout>
