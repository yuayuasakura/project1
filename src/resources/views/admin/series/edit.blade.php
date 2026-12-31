<x-main-layout title="シリーズの編集">
    @include('admin.partials.header', ['current' => 'series'])
    <h1 style="font-size: 18px; font-weight: bold; margin-bottom: 16px;">シリーズの編集</h1>
    @include('admin.series.form')
</x-main-layout>
