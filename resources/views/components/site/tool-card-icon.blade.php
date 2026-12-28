@props(['icon'])

<svg {{ $attributes->class(['shrink-0']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('fa-dharmachakra')
            <circle cx="12" cy="12" r="8" /><circle cx="12" cy="12" r="3" /><path d="M12 2v7m0 6v7M2 12h7m6 0h7M5 5l5 5m4 4 5 5M5 19l5-5m4-4 5-5" />
            @break
        @case('fa-qrcode')
            <path d="M3 3h6v6H3Zm12 0h6v6h-6ZM3 15h6v6H3Zm12-2v3h-3v5h4m3-8h2v4h-3v4h3M6 6h.01M18 6h.01M6 18h.01" />
            @break
        @case('fa-award')
            <circle cx="12" cy="8" r="6" /><path d="m8 13-2 9 6-3 6 3-2-9m-4-8 .8 1.7 1.9.3-1.4 1.3.3 1.9-1.6-.9-1.6.9.3-1.9L9.3 7l1.9-.3Z" />
            @break
        @case('fa-chalkboard')
            <path d="M3 4h18v14H3ZM8 22l2-4m6 4-2-4M7 9h10M7 13h6" />
            @break
        @case('fa-keyboard')
            <rect x="2" y="5" width="20" height="14" rx="3" /><path d="M6 9h.01M10 9h.01M14 9h.01M18 9h.01M6 12h.01M10 12h.01M14 12h.01M18 12h.01M7 16h10" />
            @break
        @case('fa-link')
            <path d="m10 14 4-4m-6 7-2 2a4 4 0 0 1-5-5l5-5a4 4 0 0 1 5 0m2-2 2-2a4 4 0 0 1 6 6l-5 5a4 4 0 0 1-5 0" />
            @break
        @case('fa-video')
            <rect x="2" y="5" width="14" height="14" rx="3" /><path d="m16 10 6-4v12l-6-4" />
            @break
        @case('fa-users')
            <path d="M15 21v-3a6 6 0 0 0-12 0v3m17 0v-3a5 5 0 0 0-3-5M13 6a4 4 0 1 1-8 0 4 4 0 0 1 8 0m4-3a4 4 0 0 1 0 7" />
            @break
        @case('fa-user')
            <circle cx="12" cy="8" r="4" /><path d="M4 21v-2a8 8 0 0 1 16 0v2" />
            @break
        @case('fa-pen')
            <path d="m3 17 12-12 4 4L7 21H3v-4m12-12 2-2a2 2 0 0 1 3 3l-1 3" />
            @break
        @case('fa-check')
            <path d="m5 12 4 4L19 6" />
            @break
    @endswitch
</svg>
