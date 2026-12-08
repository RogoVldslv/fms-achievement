@props([
    'user',
    'size' => 'sm',
])

@php
    /** @var \App\Models\User $user */
    $avatarUrl = $user->avatarUrl();
    $initials = $user->initials();

    $sizeClasses = match ($size) {
        'card' => 'mx-auto aspect-[4/5] w-60 max-w-full rounded-xl text-3xl',
        'lg' => 'h-36 w-36 rounded-xl text-3xl',
        'md' => 'h-9 w-9 rounded-full text-xs',
        default => 'h-7 w-7 rounded-full text-[11px]',
    };
@endphp

@if ($avatarUrl)
    <img
        src="{{ $avatarUrl }}"
        alt="{{ $user->fullName() }}"
        {{ $attributes->class([$sizeClasses, 'border border-slate-200 object-cover object-top shrink-0']) }}
    >
@else
    <span
        {{ $attributes->class([$sizeClasses, 'inline-flex shrink-0 items-center justify-center border border-orange-200 bg-orange-50 font-bold text-orange-600']) }}
    >
        {{ $initials }}
    </span>
@endif
