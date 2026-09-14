@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'Edit room')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.rooms.update', $room) }}">
            @method('PUT')
            @include('admin.moore-park.rooms._form')
        </form>
    </div>
@endsection
