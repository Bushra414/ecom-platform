@extends('store.layout.app')

@section('title', __('Shaabyati — Shopping Streets Marketplace'))

@section('content')
<div class="flex flex-col w-full bg-[#F8FAFC]">
    @include('store.sections.hero')
    @include('store.sections.home-categories')
    @include('store.sections.deals')
    @include('store.sections.districts')
    @include('store.sections.departments')
    @include('store.sections.featured-shops')
    @include('store.sections.brands')
    @include('store.sections.recently-viewed')
    @include('store.sections.features')
</div>
@endsection
