@extends('partner.layout')
@section('title', 'Partner Terms and Conditions')
@section('main_class', 'bg-paper py-12 md:py-20 px-5')
@section('content')
@include('partials.policy-doc', ['title' => 'Partner Terms and Conditions', 'meta' => 'Version ' . $version, 'html' => $html])
@endsection
