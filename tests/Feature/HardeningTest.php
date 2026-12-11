<?php

use Illuminate\Support\HtmlString;
use Illuminate\View\ComponentAttributeBag;
use Malevich\Element;
use Malevich\Malevich;
use Malevich\MalevichServiceProvider;
use Malevich\Support\ClassList;
use Malevich\Support\ComponentTagCompiler;
use Malevich\Support\HtmlTagCompiler;

function bootWith(array $config): void
{
    config($config);
    (new MalevichServiceProvider(app()))->boot();
}

it('refuses option names that would replace built-in Blade directives', function (string $name) {
    bootWith(['malevich.options' => [$name]]);
})->with(['if', 'class', 'foreach', 'props'])->throws(InvalidArgumentException::class, 'is a built-in Blade directive');

it('refuses option names that clash with Malevich directives', function () {
    bootWith(['malevich.options' => ['compound']]);
})->throws(InvalidArgumentException::class, 'used both as directives.compound and in options');

it('refuses option names that are methods of $attributes', function () {
    bootWith(['malevich.options' => ['merge']]);
})->throws(InvalidArgumentException::class, 'is already a method of $attributes');

it('refuses invalid option names', function () {
    bootWith(['malevich.options' => ['my-size']]);
})->throws(InvalidArgumentException::class, 'is not a valid directive name');

it('refuses a render directive that is also an option', function () {
    bootWith(['malevich.options' => ['variant', 'attributes']]);
})->throws(InvalidArgumentException::class, 'used both as directives.attributes and in options');

it('accepts the default and custom names', function () {
    bootWith(['malevich.options' => ['variant', 'size', 'color', 'radius', 'tone'], 'malevich.directives.attributes' => 'styles']);

    expect(true)->toBeTrue();
});

it('does not rewrite @attributes inside quoted attribute values or echoes', function () {
    $compiled = ComponentTagCompiler::compile(<<<'BLADE'
        <x-foo title="press @attributes now" :label="'@attributes'" data-x='a @attributes b' @attributes />
    BLADE);

    expect($compiled)
        ->toContain('title="press @attributes now"')
        ->toContain(":label=\"'@attributes'\"")
        ->toContain("data-x='a @attributes b'")
        ->toContain('<?php $__malevichAttributes = \Malevich\Malevich::attributes($attributes ?? null, get_defined_vars()); echo $__malevichAttributes->debugComment(); ?><x-foo')
        ->toContain(':attributes="$__malevichAttributes->toAttributeBag()"');
});

it('splits multi-line class strings on any whitespace', function () {
    $classes = (new ClassList)->add("inline-flex\n    items-center\tgap-2")->add('items-center');

    expect((string) $classes)->toBe('inline-flex items-center gap-2');
});

it('finds @attributes on a component tag with ">" inside a quoted attribute', function () {
    expect($this->render('<x-alpine />'))->toBe('<span x-show="count > 0" class="v-a"><i class="ic" title="a)b"></i></span>');
});

it('keeps double quotes and parentheses in @attributes arguments on component tags', function () {
    expect(ComponentTagCompiler::compile('<x-foo @attributes("icon", merge: [\'title\' => "a)b"]) />'))
        ->toBe('<?php $__malevichAttributes = \Malevich\Malevich::attributes($attributes ?? null, get_defined_vars(), "icon", merge: [\'title\' => "a)b"]); echo $__malevichAttributes->debugComment(); ?><x-foo :attributes="$__malevichAttributes->toAttributeBag()" />');
});

it('leaves the template untouched when the regex gives up', function () {
    $jit = ini_get('pcre.jit');
    $limit = ini_get('pcre.backtrack_limit');
    ini_set('pcre.jit', '0');
    ini_set('pcre.backtrack_limit', '1');

    try {
        expect(ComponentTagCompiler::compile('<x-foo a="b" @attributes />'))->toBe('<x-foo a="b" @attributes />')
            ->and(HtmlTagCompiler::compile('<b a="b" class="c" @attributes>'))->toBe('<b a="b" class="c" @attributes>');
    } finally {
        ini_set('pcre.jit', (string) $jit);
        ini_set('pcre.backtrack_limit', (string) $limit);
    }
});

it('explains that @attributes needs a component', function () {
    $this->render('<p @attributes></p>');
})->throws(Exception::class, 'only work inside a Blade component');

it('does not let a quote in a class map break out of the attribute', function () {
    expect($this->render('<x-unsafe-classes :classes="$classes" />', ['classes' => '"><script>alert(1)</script>']))
        ->toBe('<div class="&quot;><script>alert(1)</script>"></div>');
});

it('does not escape the classes a second time', function () {
    expect($this->render('<x-unsafe-classes classes="a" class="{{ \'b&c\' }}" />'))->toBe('<div class="a b&amp;c"></div>');
});

it('treats stringable defaults and overrides as attribute text', function () {
    $value = new HtmlString('A "quoted" & labeled value');
    $element = (new Element(new ComponentAttributeBag))->merge(['title' => $value])->override(['aria-label' => $value]);

    expect($element->toHtml())->toBe('title="A &quot;quoted&quot; &amp; labeled value" aria-label="A &quot;quoted&quot; &amp; labeled value"');
});

it('requires valid names for defaults and overrides', function () {
    $element = new Element(new ComponentAttributeBag);

    expect(fn () => $element->merge(['invalid name' => 'title']))->toThrow(InvalidArgumentException::class, 'valid attribute name')
        ->and(fn () => $element->override(['invalid name' => 'title']))->toThrow(InvalidArgumentException::class, 'valid attribute name');
});

it('keeps memoized results per element', function () {
    $bag = new ComponentAttributeBag;
    Malevich::recipe($bag)->option('size', ['sm' => 's', 'lg' => 'l']);

    $small = (new Element($bag))->size('sm');

    expect($small->toClasses())->toBe('s')
        ->and($small->size('lg')->toClasses())->toBe('l')
        ->and($small->toClasses())->toBe('s')
        ->and((string) $small->merge(['id' => 'x']))->toBe('class="s" id="x"');
});

it('releases the previous element in the scope of a compiled tag', function () {
    $bag = new ComponentAttributeBag;
    $__malevichAttributes = Malevich::attributes($bag, get_defined_vars());
    $previous = WeakReference::create($__malevichAttributes);

    $__malevichAttributes = Malevich::attributes($bag, get_defined_vars());

    expect($previous->get())->toBeNull()
        ->and($__malevichAttributes->toHtml())->toBe('');
});

it('rewrites @attributes only inside component tags', function () {
    $compiled = ComponentTagCompiler::compile(<<<'BLADE'
        <x-foo a="b" @attributes('icon', merge: ['x' => 'y']) />
        <span @attributes></span>
        <x-bar title="mail@attributes.com" />
        @verbatim <x-baz @attributes /> @endverbatim
    BLADE);

    expect($compiled)
        ->toContain("<?php \$__malevichAttributes = \Malevich\Malevich::attributes(\$attributes ?? null, get_defined_vars(), 'icon', merge: ['x' => 'y']); echo \$__malevichAttributes->debugComment(); ?><x-foo a=\"b\" :attributes=\"\$__malevichAttributes->toAttributeBag()\" />")
        ->toContain('<span @attributes></span>')
        ->toContain('title="mail@attributes.com"')
        ->toContain('<x-baz @attributes />');
});
