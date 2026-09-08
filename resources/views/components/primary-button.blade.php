<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-5 py-2.5 bg-navy-600 border border-transparent rounded-full font-semibold text-sm text-white tracking-wide hover:bg-navy-700 focus:bg-navy-700 active:bg-navy-800 focus:outline-none focus:ring-2 focus:ring-sky focus:ring-offset-2 transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
