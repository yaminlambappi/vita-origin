@extends('layouts.base')
@section('title', 'Beverage preview')
@section('content')
    <h1>Beverage preview</h1>
    <p>DEMO · Concept packaging for internal review. <a href="{{ $previewUrl }}">Open full screen</a></p>
    <iframe src="{{ $previewUrl }}" title="Vita-Origin beverage collection" style="width:100%;height:78vh;border:0;border-radius:18px"></iframe>
@endsection
