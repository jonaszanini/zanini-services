@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'New guest')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.guests.store') }}" enctype="multipart/form-data">
            @include('admin.moore-park.guests._form')
        </form>
    </div>
@endsection
