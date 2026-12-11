<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Application Components
    |--------------------------------------------------------------------------
    |
    | The directory where make:malevich creates anonymous Blade components.
    | A prefix of 'ui' gives them tags such as <x-ui::button>.
    |
    */

    'path' => resource_path('views/components'),
    'prefix' => null,

    /*
    |--------------------------------------------------------------------------
    | Options
    |--------------------------------------------------------------------------
    |
    | An option is a prop that picks classes: <x-button variant="ghost">.
    | Every name listed here gets its own Blade directive that declares the
    | class map (@variant([...])). When attribute bag macros are enabled, it
    | also gets a shortcut like $attributes->variant('ghost').
    | Add your own options, such as 'radius' or 'shadow'.
    |
    | If the size() macro name is taken, remove 'size' from this list and
    | declare @option('size', [...]) in the component. Call it with
    | $attributes->option('size', 'lg') and keep <x-button size="lg">.
    |
    */

    'options' => [
        'variant',
        'size',
        'color',
    ],

    /*
    |--------------------------------------------------------------------------
    | Directive Names
    |--------------------------------------------------------------------------
    |
    | Rename a built-in Malevich directive by its role. For example, set
    | 'option' => 'malevichOption' to resolve a clash with another @option.
    | This mapping only affects Blade directives. Options such as @size get
    | their names from 'options'. Run `php artisan view:clear` after renaming.
    |
    */

    'directives' => [
        'attributes' => 'attributes',
        'base' => 'base',
        'option' => 'option',
        'compound' => 'compound',
        'cases' => 'cases',
        'styled' => 'styled',
    ],

    /*
    |--------------------------------------------------------------------------
    | Attribute Bag Macros
    |--------------------------------------------------------------------------
    |
    | Add shortcuts to Blade's $attributes, including for(), use(), option(),
    | classesFor(), and one method per option, such as variant() or size().
    | Set this to false to skip all Malevich macro registrations, for example
    | if your app already defines for(), whose name is fixed in Malevich.
    | Use Blade directives or (new \Malevich\Element($attributes))->for('icon')
    | to render Malevich attributes without the shortcuts.
    |
    */

    'attribute_bag_macros' => true,

    /*
    |--------------------------------------------------------------------------
    | Default Target
    |--------------------------------------------------------------------------
    |
    | Target name of the component's root element. Only change it if you
    | really need a named target called 'default'.
    |
    */

    'default_target' => 'default',

    /*
    |--------------------------------------------------------------------------
    | Data Attributes
    |--------------------------------------------------------------------------
    |
    | Put the resolved value of every option on the component's main element:
    | <button data-variant="primary" data-size="lg">. Style children with
    | Tailwind's group-data-[variant=primary]: or select elements in tests.
    | A boolean option is written as data-loading when true, left out when false.
    |
    */

    'data_attributes' => false,

    /*
    |--------------------------------------------------------------------------
    | Class Merging
    |--------------------------------------------------------------------------
    |
    | 'auto'  - resolve Tailwind conflicts (px-4 vs px-8) with tailwind-merge
    |           when gehrisandro/tailwind-merge-laravel (or -php) is installed
    | false   - only remove duplicate classes
    |
    | Malevich::mergeClassesUsing() in a service provider always wins.
    |
    */

    'merge_classes' => 'auto',

    /*
    |--------------------------------------------------------------------------
    | Strict Mode
    |--------------------------------------------------------------------------
    |
    | Throw when an option gets a value its class maps don't define
    | (size="xl"), instead of silently rendering no classes. Meant for
    | development and tests. Malevich::strict(...) in a service provider
    | wins over this value.
    |
    */

    'strict' => env('MALEVICH_STRICT', false),

    /*
    |--------------------------------------------------------------------------
    | Debug Mode
    |--------------------------------------------------------------------------
    |
    | Print an HTML comment in front of every element that explains its
    | classes: the component, each option's value and where it came from,
    | and which declaration added which classes. Never in production.
    | Malevich::debug(...) in a service provider wins over this value.
    |
    */

    'debug' => env('MALEVICH_DEBUG', false),

];
