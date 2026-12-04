@extends('layouts.dashboard', ['heading' => __('QR Studio')])

@section('content')
@include('restaurant.tables.shared-print-options')
@include('restaurant.tables.design-settings')
@endsection
