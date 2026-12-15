<?php

it('renders the Boost guidelines without executing the documented Blade directives', function () {
    $guidelines = view()->file(__DIR__.'/../../resources/boost/guidelines/core.blade.php')->render();

    expect($guidelines)
        ->toContain('@props(', '@variant(', '@attributes(', '{{ $slot }}')
        ->not->toContain('@verbatim', '@endverbatim');
});
