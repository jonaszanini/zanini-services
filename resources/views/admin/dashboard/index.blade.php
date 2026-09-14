@extends('admin.layouts.app')

@section('heading', 'Dashboard')
@section('subtitle', 'Welcome back.')

@section('content')
    <div class="admin-card">
        <div class="admin-card__title">Welcome to Zanini Services</div>
        <p>
            This is the central hub for Zanini Services. Sub-apps will appear in the
            sidebar on the left as they are added &mdash; each one plugs into this
            same layout, navbar, and design system.
        </p>
        <p style="margin-bottom: 0;">
            Signed in as <strong>{{ auth()->user()->getUsername() }}</strong>.
        </p>
    </div>

    <div class="admin-card">
        <div class="admin-card__title">Getting started</div>
        <p>
            The <strong>Items</strong> page in the sidebar is a working example
            CRUD screen built with the shared admin CSS components
            (<code>.admin-card</code>, <code>.admin-table</code>, <code>.admin-btn</code>,
            <code>.admin-input</code>, etc.) so new sub-apps can copy its patterns.
        </p>
        <a href="{{ route('admin.items.index') }}" class="admin-btn admin-btn--primary">
            View Items example
        </a>
    </div>
@endsection
