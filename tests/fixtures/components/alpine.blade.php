@props(['variant' => 'a'])

@variant(['a' => 'v-a'])
@base('icon', 'ic')

<x-test-span x-show="count > 0" @attributes>
    <x-test-icon @attributes("icon", merge: ['title' => 'a)b']) />
</x-test-span>
