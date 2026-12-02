<button style="background-color: #000098; color: #fff;" {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center px-4 py-2 bg-navy border border-transparent rounded-md font-semibold text-sm text-white hover:bg-navy-700 focus:bg-navy-700 active:bg-navy-900 focus:outline-none focus:ring-2 focus:ring-gold focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-40 disabled:cursor-not-allowed']) }}>
    {{ $slot }}
</button>
