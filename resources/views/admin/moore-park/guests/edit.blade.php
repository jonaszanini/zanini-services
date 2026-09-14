@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Edit guest')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.guests.update', $guest) }}" enctype="multipart/form-data">
            @method('PUT')
            @include('admin.moore-park.guests._form')
        </form>
    </div>
@endsection
