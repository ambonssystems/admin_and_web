@extends('partner.layout')
@section('title', 'User Policy')
@section('robots', 'index, follow')
@section('main_class', 'bg-paper py-12 md:py-20 px-5')
@section('content')
@include('partials.policy-doc', ['title' => 'User Policy', 'meta' => $updated ? 'Last updated ' . $updated : null, 'html' => $html])
@endsection
