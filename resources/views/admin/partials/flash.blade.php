@if (session('flash_success'))
    <div class="admin-flash admin-flash--success" role="status">{{ session('flash_success') }}</div>
@endif

@if (session('flash_warning'))
    <div class="admin-flash admin-flash--warning" role="status">{{ session('flash_warning') }}</div>
@endif

@if (session('flash_error'))
    <div class="admin-flash admin-flash--error" role="alert">{{ session('flash_error') }}</div>
@endif

@if ($errors->any())
    <div class="admin-flash admin-flash--error" role="alert">
        <strong>Please fix the following:</strong>
        <ul style="margin: 6px 0 0; padding-left: 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
