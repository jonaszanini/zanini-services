{{--
    Sidebar navigation. Add each future sub-app as another <li> here -
    that's the only change needed to expose it in the main hub.
--}}
<aside class="admin-sidebar" data-sidebar>
    <div class="admin-sidebar__section">Zanini Services</div>
    <ul class="admin-sidebar__nav">
        <li>
            <a href="{{ route('admin.dashboard') }}"
               class="admin-sidebar__link {{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <span class="admin-sidebar__icon" aria-hidden="true">&#9635;</span>
                Dashboard
            </a>
        </li>
        <li>
            <a href="{{ route('admin.items.index') }}"
               class="admin-sidebar__link {{ request()->routeIs('admin.items.*') ? 'is-active' : '' }}">
                <span class="admin-sidebar__icon" aria-hidden="true">&#9776;</span>
                Items
            </a>
        </li>
    </ul>

    <div class="admin-sidebar__section">Sub-apps</div>
    <ul class="admin-sidebar__nav">
        <li>
            <a href="{{ route('admin.moore-park.dashboard') }}"
               class="admin-sidebar__link {{ request()->routeIs('admin.moore-park.*') ? 'is-active' : '' }}">
                <span class="admin-sidebar__icon" aria-hidden="true">&#127968;</span>
                Moore Park
            </a>
        </li>
        <li>
            <a href="{{ route('admin.book-studio.index') }}"
               class="admin-sidebar__link {{ request()->routeIs('admin.book-studio.*') ? 'is-active' : '' }}">
                <span class="admin-sidebar__icon" aria-hidden="true">&#128214;</span>
                Book Studio
            </a>
        </li>
    </ul>
</aside>
<div class="admin-sidebar__backdrop" data-sidebar-backdrop></div>
