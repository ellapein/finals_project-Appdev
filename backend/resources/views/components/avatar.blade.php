@props(['name', 'size' => ''])
@php
    $colors = ['#4f46e5', '#0d9488', '#d97706', '#db2777', '#2563eb', '#7c3aed', '#059669', '#dc2626'];
    $sum = array_sum(array_map('ord', str_split($name)));
    $initials = collect(preg_split('/\s+/', trim($name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
@endphp
<span class="avatar {{ $size }}" style="background: {{ $colors[$sum % count($colors)] }}" aria-hidden="true">{{ $initials }}</span>
