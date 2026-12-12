@props(['nome'])

<svg {{ $attributes->class('icona') }} viewBox="0 0 24 24" fill="none" stroke="currentColor"
    stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    <use href="{{ asset('img/iconas.svg') }}#{{ $nome }}"></use>
</svg>
