@props(['name'])
{{-- Simple line icons that use the text color (so they turn white in the sidebar). Usage: <x-icon name="home" /> --}}
<svg class="icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('home') <path d="M3 11l9-8 9 8"/><path d="M5 10v10h5v-6h4v6h5V10"/> @break
    @case('evaluate') <rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9z"/><path d="m9 14 2 2 4-4"/> @break
    @case('team') <circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><circle cx="17" cy="9" r="2.5"/><path d="M17 14c2.6 0 4.5 1.8 4.5 4.5"/> @break
    @case('grade') <path d="M2 9l10-5 10 5-10 5z"/><path d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5"/><path d="M22 9v6"/> @break
    @case('guide') <path d="M9 18h6M10 21h4"/><path d="M12 3a6 6 0 0 0-3.5 10.9c.6.5 1 1.2 1 2.1h5c0-.9.4-1.6 1-2.1A6 6 0 0 0 12 3z"/> @break
    @case('chart') <path d="M4 20V10M10 20V4M16 20v-8M22 20H2"/> @break
@endswitch
</svg>