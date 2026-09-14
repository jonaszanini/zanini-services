@extends('admin.layouts.app')

@section('heading', 'Edit Item')

@section('content')
    <div class="admin-card">
        <form method="POST" action="{{ route('admin.items.update', $item) }}">
            @method('PUT')
            @include('admin.items._form')
        </form>
    </div>
@endsection
