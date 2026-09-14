<nav class="mp-subnav" aria-label="Moore Park sections">
    <a href="{{ route('admin.moore-park.dashboard') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.moore-park.dashboard') ? 'is-active' : '' }}">
        Dashboard
    </a>
    <a href="{{ route('admin.moore-park.rooms.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.moore-park.rooms.*') || request()->routeIs('admin.moore-park.assignments.*') ? 'is-active' : '' }}">
        Rooms
    </a>
    <a href="{{ route('admin.moore-park.guests.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.moore-park.guests.*') ? 'is-active' : '' }}">
        Guests
    </a>
    <a href="{{ route('admin.moore-park.transactions.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.moore-park.transactions.*') ? 'is-active' : '' }}">
        Ledger
    </a>
    <a href="{{ route('admin.moore-park.settings.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.moore-park.settings.*') || request()->routeIs('admin.moore-park.etransfer-emails.*') || request()->routeIs('admin.moore-park.utilities.*') ? 'is-active' : '' }}">
        Settings
    </a>
</nav>
