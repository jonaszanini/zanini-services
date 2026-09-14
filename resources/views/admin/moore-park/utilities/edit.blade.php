@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Edit utility')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.utilities.update', $utility) }}">
            @method('PUT')
            @include('admin.moore-park.utilities._form')
        </form>
    </div>
@endsection
