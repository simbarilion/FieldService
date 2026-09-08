@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-navy-700 text-sm font-medium leading-5 text-navy-900 focus:outline-none focus:border-navy-800 transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-navy-500 hover:text-navy-800 hover:border-navy-200 focus:outline-none focus:text-navy-800 focus:border-navy-300 transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
