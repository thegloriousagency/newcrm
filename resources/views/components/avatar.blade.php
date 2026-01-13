@props(['src' => null, 'name' => '', 'size' => 'md', 'fallback' => null])

@php
    $sizeClasses = match($size) {
        'sm' => 'w-8 h-8 text-xs',
        'md' => 'w-12 h-12 text-sm',
        'lg' => 'w-24 h-24 text-xl',
        'xl' => 'w-32 h-32 text-2xl',
        default => 'w-12 h-12 text-sm'
    };

    // Generate initials from name
    $words = explode(' ', $name);
    $initials = count($words) >= 2
        ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1))
        : strtoupper(substr($name, 0, 2));

    $bgColor = null;
    $textColor = 'text-white';

    if ($fallback === 'client') {
        $bgColor = 'bg-blue-100';
        $textColor = 'text-blue-700';
    } elseif ($fallback === 'project') {
        $bgColor = 'bg-red-100';
        $textColor = 'text-red-700';
    } else {
        // Generate a consistent color based on name
        $colors = [
            'bg-blue-500',
            'bg-green-500',
            'bg-purple-500',
            'bg-pink-500',
            'bg-indigo-500',
            'bg-yellow-500',
            'bg-red-500',
        ];
        $colorIndex = abs(crc32($name)) % count($colors);
        $bgColor = $colors[$colorIndex];
    }
@endphp

@if($src)
    <img src="{{ $src }}"
         alt="{{ $name }}"
         {{ $attributes->merge(['class' => "{$sizeClasses} rounded-lg object-cover"]) }}>
@else
    <div {{ $attributes->merge(['class' => "{$sizeClasses} {$bgColor} rounded-lg flex items-center justify-center {$textColor} font-semibold"]) }}>
        {{ $initials }}
    </div>
@endif
