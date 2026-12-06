@extends('layouts.admin')
@section('title', 'Sửa danh mục')

@section('content')
<h1 class="h3 mb-4">Sửa danh mục: {{ $category->name }}</h1>
@include('admin.categories._form', ['category' => $category])
@endsection
