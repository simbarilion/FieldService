@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-navy-200 focus:border-navy-500 focus:ring-navy-500 rounded-lg shadow-sm']) }}>
