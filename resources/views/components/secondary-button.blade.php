<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center px-5 py-2.5 bg-white/80 border border-navy-200 rounded-full font-semibold text-sm text-navy-800 tracking-wide shadow-sm hover:bg-paper focus:outline-none focus:ring-2 focus:ring-sky focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
