@extends('layouts.admin')
@section('title', 'Sửa mã giảm giá')

@section('content')
<h1 class="h3 mb-4">Sửa mã giảm giá: {{ $coupon->code }}</h1>
@include('admin.coupons._form', ['coupon' => $coupon])
@endsection
