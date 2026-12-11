@props(['variant' => 'primary', 'as' => 'button'])

@base('btn')
@variant(['primary' => 'btn-primary', 'ghost' => 'btn-ghost'])
@base('icon', 'icon')

<x-passthrough @attributes>
    <span @attributes('icon')></span>{{ $slot }}
</x-passthrough>
