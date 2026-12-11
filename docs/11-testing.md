# Testing and CI

Malevich adds class assertions for your tests and a command that finds typos in all your views before anything is rendered.

## Testing a component's classes

`assertSee('class="..."')` breaks as soon as the class order changes. Use the class assertions instead. They pass when **one element** has **all** the classes, in any order:

```php
$this->blade('<x-button variant="danger">Delete</x-button>')
    ->assertSeeClasses('bg-red-600 text-white')
    ->assertDontSeeClasses('bg-zinc-900');

$this->get('/settings')->assertSeeClasses(['rounded-2xl', 'shadow-xl']);
```

They work on `$this->blade()`, `$this->component()` and HTTP responses.

With Pest there's an expectation too:

```php
use Illuminate\Support\Facades\Blade;

expect(Blade::render('<x-badge color="green">New</x-badge>'))
    ->toHaveClasses('bg-green-100 text-green-700');
```

A failure lists the class attributes it found, so a missing or misspelled class is easy to spot.

> [!TIP]
> Turn on [strict mode](10-debugging.md#strict-mode) in your tests (`MALEVICH_STRICT=true` in `phpunit.xml`), and a test fails as soon as a view uses a value a component doesn't know.

---

Next: [Artisan commands](12-commands.md)
