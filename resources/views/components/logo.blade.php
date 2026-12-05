@props(['class' => 'h-10 w-10'])

{{-- Logo Sinar Mart: matahari pagi di atas keranjang belanja. --}}
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 64 64" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <g stroke="currentColor" stroke-width="3" stroke-linecap="round">
        <path d="M32 3v7" />
        <path d="M17.5 8.5l4 6" />
        <path d="M46.5 8.5l-4 6" />
        <path d="M6.5 22l6.5 3" />
        <path d="M57.5 22l-6.5 3" />
    </g>
    <circle cx="32" cy="23" r="8.5" fill="currentColor" />
    <path d="M21.5 34.5h21a4 4 0 0 1 0 8h-21a4 4 0 0 1 0-8Z" fill="currentColor" opacity=".35" />
    <path d="M10 38h44l-5.5 19h-33L10 38Z" fill="currentColor" />
    <path d="M23 38a9 9 0 0 1 18 0" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" />
    <path d="M22 46h20" stroke="white" stroke-width="3" stroke-linecap="round" opacity=".55" />
</svg>
