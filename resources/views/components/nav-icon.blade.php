@props(['name'])
<svg {{ $attributes->merge(['class' => 'nav-svg', 'viewBox' => '0 0 24 24', 'fill' => 'none', 'aria-hidden' => 'true']) }}>
    @switch($name)
        @case('home')
            <path d="M3.5 10.5 12 3.7l8.5 6.8v9.2h-5.3v-5.8H8.8v5.8H3.5z" />
            @break
        @case('help')
            <circle cx="12" cy="12" r="9" /><path d="M9.8 9a2.4 2.4 0 1 1 3.7 2c-1 .7-1.5 1.1-1.5 2.3M12 17.4h.01" />
            @break
        @case('products')
            <path d="m4 7.4 8-4 8 4-8 4zM4 7.4v9.2l8 4 8-4V7.4M12 11.4v9.2" />
            @break
        @case('partners')
            <circle cx="9" cy="8.2" r="3" /><circle cx="17" cy="9.4" r="2.2" /><path d="M3.8 19c.4-3.2 2.2-5 5.2-5s4.8 1.8 5.2 5M14.5 14.8c2.8-.6 4.8.9 5.4 3.7" />
            @break
        @case('trade')
            <path d="M4 7h13M14 4l3 3-3 3M20 17H7M10 14l-3 3 3 3" />
            @break
        @case('shipping')
            <path d="M3 6h11v11H3zM14 10h3.5l3 3.4V17H14z" /><circle cx="7" cy="18" r="2" /><circle cx="17.5" cy="18" r="2" />
            @break
        @case('warehouse')
            <path d="m3 9 9-5 9 5v11H3zM7 20v-7h10v7M7 9h.01M12 9h.01M17 9h.01" />
            @break
        @case('warranty')
            <path d="M12 3.2 19 6v5.3c0 4.3-2.7 7.7-7 9.5-4.3-1.8-7-5.2-7-9.5V6z" /><path d="m8.7 12 2.1 2.1 4.6-4.6" />
            @break
        @case('tools')
            <path d="M14.5 6.3a4 4 0 0 0-5.1 5.1L4 16.8V20h3.2l5.4-5.4a4 4 0 0 0 5.1-5.1l-2.4 2.4-3.2-3.2z" />
            @break
        @case('accounting')
            <rect x="4" y="3.5" width="16" height="17" rx="2" /><path d="M7.5 7.5h9M8 12h.01M12 12h.01M16 12h.01M8 16h.01M12 16h.01M16 16h.01" />
            @break
        @case('system')
            <circle cx="12" cy="12" r="3" /><path d="M19.3 13.5a7.7 7.7 0 0 0 0-3l2-1.5-2-3.4-2.5 1a8 8 0 0 0-2.6-1.5L13.8 2h-4l-.4 3.1a8 8 0 0 0-2.6 1.5l-2.5-1-2 3.4 2 1.5a7.7 7.7 0 0 0 0 3l-2 1.5 2 3.4 2.5-1a8 8 0 0 0 2.6 1.5l.4 3.1h4l.4-3.1a8 8 0 0 0 2.6-1.5l2.5 1 2-3.4z" />
            @break
        @case('logout')
            <path d="M10 4H5v16h5M14 8l4 4-4 4M8 12h10" />
            @break
        @case('search')
            <circle cx="10.5" cy="10.5" r="5.5" /><path d="m15 15 5 5" />
            @break
        @case('menu')
            <path d="M4 7h16M4 12h16M4 17h16" />
            @break
        @case('back')
            <path d="m14.5 5-7 7 7 7" />
            @break
        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>
