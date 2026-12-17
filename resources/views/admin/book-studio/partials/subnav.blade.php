@php
    $studioTargetBook = $currentBook ?? ($defaultStudioBook ?? 'L01');
@endphp

<nav class="mp-subnav" aria-label="Book Studio sections">
    <a href="{{ route('admin.book-studio.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.book-studio.index') ? 'is-active' : '' }}">
        Books Catalog
    </a>
    <a href="{{ route('admin.book-studio.show', $studioTargetBook) }}"
       class="mp-subnav__link {{ request()->routeIs('admin.book-studio.show') ? 'is-active' : '' }}">
        Book Details &amp; Studio
    </a>
    <a href="{{ route('admin.book-studio.pipeline.index') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.book-studio.pipeline.*') ? 'is-active' : '' }}">
        Esteira de Produ&ccedil;&atilde;o (7 Etapas)
    </a>
    <a href="{{ route('admin.book-studio.pricing') }}"
       class="mp-subnav__link {{ request()->routeIs('admin.book-studio.pricing') ? 'is-active' : '' }}">
        Lulu Specs &amp; Pricing
    </a>
</nav>
