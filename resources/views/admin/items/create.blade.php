@extends('admin.layouts.app')

@section('heading', 'New Item')

@section('content')
    <div class="admin-card">
        <form method="POST" action="{{ route('admin.items.store') }}">
            @include('admin.items._form')
        </form>
    </div>
@endsection
