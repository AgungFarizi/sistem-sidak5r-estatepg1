@props(['name', 'class' => 'h-4 w-4'])
<svg {{ $attributes->merge(['class' => $class]) }} xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('globe') <circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/> @break
    @case('menu') <path d="M4 7h16M4 12h16M4 17h16"/> @break
    @case('plus') <path d="M12 5v14M5 12h14"/> @break
    @case('camera') <path d="M4 8h3l2-3h6l2 3h3a1 1 0 0 1 1 1v9a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1z"/><circle cx="12" cy="13" r="3.5"/> @break
    @case('check') <path d="M5 12.5l4.5 4.5L19 7.5"/> @break
    @case('x') <path d="M6 6l12 12M18 6L6 18"/> @break
    @case('clock') <circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/> @break
    @case('alert') <path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17.5v.01"/> @break
    @case('home') <path d="M4 11l8-7 8 7v9a1 1 0 0 1-1 1h-4v-6H9v6H5a1 1 0 0 1-1-1z"/> @break
    @case('list') <rect x="6" y="4" width="12" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12h6M9 16h4"/> @break
    @case('users') <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0M16 4.5a3.5 3.5 0 0 1 0 7M18 14a6.5 6.5 0 0 1 3.5 6"/> @break
    @case('settings') <path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/> @break
    @case('upload') <path d="M12 16V4M7 9l5-5 5 5M4 20h16"/> @break
    @case('download') <path d="M12 4v12M7 11l5 5 5-5M4 20h16"/> @break
    @case('logout') <path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M16 8l4 4-4 4M20 12H9"/> @break
    @case('calendar') <rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M8 3v4M16 3v4"/> @break
    @case('user') <circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/> @break
    @case('shield') <path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/><path d="M9 12l2 2 4-4"/> @break
    @case('arrow-left') <path d="M19 12H5M11 6l-6 6 6 6"/> @break
    @case('pin') <path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/> @break
    @case('star') <path d="M12 3.5l2.7 5.5 6 .9-4.4 4.2 1 6-5.3-2.8-5.3 2.8 1-6L3.3 9.9l6-.9z"/> @break
    @case('pencil') <path d="M4 20h4L19 9l-4-4L4 16zM13.5 6.5l4 4"/> @break
    @case('trash') <path d="M5 7h14M10 7V4h4v3M7 7l1 13h8l1-13"/> @break
    @case('trend') <path d="M3 17l6-6 4 4 8-8M15 7h6v6"/> @break
    @case('send') <path d="M21 3L10 14M21 3l-7 18-4-7-7-4z"/> @break
    @case('arrow-up') <path d="M12 19V5M6 11l6-6 6 6"/> @break
    @case('arrow-down') <path d="M12 5v14M6 13l6 6 6-6"/> @break
    @case('minus') <path d="M5 12h14"/> @break
    @case('chevron-right') <path d="M9 5l7 7-7 7"/> @break
    @case('arrow-right') <path d="M5 12h14M13 6l6 6-6 6"/> @break
    @case('inbox') <path d="M4 13l2.5-7.5A1 1 0 0 1 7.4 5h9.2a1 1 0 0 1 .9.5L20 13M4 13v5a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-5M4 13h4.5a1.5 1.5 0 0 0 1.5 1.5h4a1.5 1.5 0 0 0 1.5-1.5H20"/> @break
    @case('eye') <path d="M2.5 12s3.5-7 9.5-7 9.5 7 9.5 7-3.5 7-9.5 7-9.5-7-9.5-7z"/><circle cx="12" cy="12" r="3"/> @break
    @case('eye-off') <path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A10.8 10.8 0 0 1 12 5c6 0 9.5 7 9.5 7a15.8 15.8 0 0 1-3.1 3.9M6.2 6.2C3.9 7.8 2.5 12 2.5 12s3.5 7 9.5 7c1 0 2-.2 2.9-.5"/> @break
@endswitch
</svg>
