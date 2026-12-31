<x-main-layout title="シリーズの登録">
    @include('admin.partials.header', ['current' => 'series'])
    <h1 style="font-size: 18px; font-weight: bold; margin-bottom: 16px;">シリーズの登録</h1>
    @include('admin.series.form')
</x-main-layout>
