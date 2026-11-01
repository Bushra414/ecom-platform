@extends('store.layout.app')

@section('title', __('Shaabyati — Enterprise Marketplace & Shopping Hub'))

@section('content')
<div class="flex flex-col w-full">
    @include('store.sections.hero')
    @include('store.sections.features')
    @include('store.sections.deals')
    @include('store.sections.brands')
    @include('store.sections.banking')
    @include('store.sections.departments')
    @include('store.sections.faq')
    @include('store.sections.searches')
</div>
@endsection
