@extends('layouts.admin')
@section('title', 'Sửa sản phẩm')

@section('content')
<h1 class="h3 mb-4">Sửa sản phẩm: {{ $product->name }}</h1>
@include('admin.products._form', ['product' => $product])
@endsection
