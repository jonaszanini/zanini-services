@extends('admin.layouts.app')

@section('heading', 'Moore Park')
@section('subtitle', 'New eTransfer email')

@section('content')
    <div class="admin-card admin-card--narrow">
        <form method="POST" action="{{ route('admin.moore-park.etransfer-emails.store') }}">
            @include('admin.moore-park.etransfer-emails._form')
        </form>
    </div>
@endsection
