<?php

declare(strict_types=1);

namespace Malevich\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Malevich\Malevich;
use Malevich\MalevichManager;
use Malevich\Support\TagScanner;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Formatter\OutputFormatter;

use function Laravel\Prompts\multiselect;

#[AsCommand(name: 'malevich:add')]
class AddCommand extends Command
{
    protected $signature = 'malevich:add
        {name?* : Kit component names, e.g. "button"; omit to pick from a list}
        {--force : Overwrite components that already exist}';

    protected $description = 'Copy ready-made kit components into your project';

    /**
     * Kit components that render other kit components, added along with them.
     *
     * @var array<string, list<string>>
     */
    private const DEPENDENCIES = [
        'input' => ['field'],
    ];

    public function handle(Filesystem $files): int
    {
        $names = array_values(array_unique((array) $this->argument('name')));

        if ($names === []) {
            if (! $this->input->isInteractive()) {
                $this->components->error('Specify at least one component name.');

                return self::FAILURE;
            }

            $names = multiselect(
                label: 'Which kit components do you want to add?',
                options: self::available($files),
                required: true,
                hint: 'Space to select, Enter to confirm.',
            );
        }

        $directory = config('malevich.components.path');

        if (! is_string($directory) || trim($directory) === '') {
            $this->components->error('Set malevich.components.path to your components directory.');

            return self::FAILURE;
        }

        $directory = rtrim($directory, '/\\');
        $requested = [];
        $status = self::SUCCESS;
        foreach (array_map('strval', $names) as $name) {
            $name = Str::replaceEnd('.blade.php', '', str_replace('\\', '/', $name));

            if (str_contains($name, '..') || ! preg_match('#^[\w-]+(?:[/.][\w-]+)*$#D', $name)) {
                $this->components->error('Invalid component name.');
                $status = self::FAILURE;

                continue;
            }

            $requested[str_replace('.', '/', $name)] = true;
        }

        $dependencies = [];
        foreach (array_keys($requested) as $name) {
            foreach (self::DEPENDENCIES[$name] ?? [] as $dependency) {
                $dependencies[$dependency] = true;
            }
        }

        $written = false;
        foreach (array_keys($dependencies + $requested) as $name) {
            $name = (string) $name;
            $path = $directory.'/'.$name.'.blade.php';

            if (! isset($requested[$name])) {
                if ($files->isFile($path)) {
                    continue;
                }
                $this->components->info("[{$name}] is required by the requested components.");
            }

            foreach (self::DEPENDENCIES[$name] ?? [] as $dependency) {
                if (! $files->isFile($directory.'/'.$dependency.'.blade.php')) {
                    $this->components->error("Cannot add [{$name}] without its [{$dependency}] component.");
                    $status = self::FAILURE;

                    continue 2;
                }
            }

            if ($this->add($files, $name, $path) !== self::SUCCESS) {
                $status = self::FAILURE;
            } else {
                $written = true;
            }
        }

        // Kit components use the theme tokens; without them Tailwind skips their colors.
        if ($written && ! $files->exists(resource_path('css/vendor/malevich.css'))) {
            $this->newLine();
            $this->line('  <fg=gray>Next:</> publish the theme tokens the kit uses and import them after Tailwind:');
            $this->line('  <info>php artisan vendor:publish --tag=malevich:theme</info>');
            $this->line("  <info>@import './vendor/malevich.css';</info> <fg=gray>in resources/css/app.css</>");
        }

        return $status;
    }

    private function add(Filesystem $files, string $name, string $path): int
    {
        $source = self::kit().'/'.$name.'.blade.php';

        if (! $files->isFile($source)) {
            $this->components->error("Kit component [{$name}] does not exist.");
            $this->line('Available: '.OutputFormatter::escape(implode(', ', self::available($files))));

            return self::FAILURE;
        }

        if ($files->isDirectory($path)) {
            $this->components->error('A directory already exists at the component path.');

            return self::FAILURE;
        }

        $exists = $files->exists($path);

        if ($exists && ! $this->option('force')) {
            $this->components->error('Component already exists.');
            $this->line('Run again with <comment>--force</comment> to overwrite it.');

            return self::FAILURE;
        }

        $files->ensureDirectoryExists(dirname($path));

        $contents = self::adaptDirectives($files->get($source));
        foreach (self::DEPENDENCIES[$name] ?? [] as $dependency) {
            $tag = Malevich::componentTag($dependency);
            $contents = strtr($contents, ["<x-{$dependency} " => "<{$tag} ", "</x-{$dependency}>" => "</{$tag}>"]);
        }

        if ($files->put($path, $contents, lock: true) !== strlen($contents)) {
            $this->components->error('Could not copy the kit component.');

            return self::FAILURE;
        }

        $this->components->info($exists ? 'Kit component overwritten.' : 'Kit component added.');
        $this->components->twoColumnDetail('File', OutputFormatter::escape($path));
        $this->components->twoColumnDetail('Tag', OutputFormatter::escape('<'.Malevich::componentTag($name).'>'));

        return self::SUCCESS;
    }

    private static function adaptDirectives(string $template): string
    {
        $names = array_flip(MalevichManager::DIRECTIVES);
        $directives = Malevich::directives();
        $options = Malevich::options();

        return TagScanner::replaceDirectives($template, function (string $source, string $name, string $expression) use ($names, $directives, $options): string {
            if (isset($names[$name])) {
                return '@'.$directives[$names[$name]].$expression;
            }

            if ($expression !== '' && in_array($name, ['variant', 'size', 'color'], true) && ! in_array($name, $options, true)) {
                return '@'.$directives['option']."('{$name}', ".substr(ltrim($expression), 1);
            }

            return $source;
        }, function (array $tag) use ($directives): string {
            $found = TagScanner::findDirective($tag['attributes'], 'attributes');

            if ($found === null) {
                return $tag[0];
            }

            return TagScanner::rebuild($tag, substr_replace($tag['attributes'], '@'.$directives['attributes'], $found['offset'], strlen('@attributes')));
        });
    }

    private static function kit(): string
    {
        return dirname(__DIR__, 3).'/resources/kit';
    }

    /**
     * Names of every kit component, e.g. `button` or `forms/input`.
     *
     * @return list<string>
     */
    private static function available(Filesystem $files): array
    {
        $available = [];

        foreach ($files->allFiles(self::kit()) as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $available[] = substr(str_replace('\\', '/', $file->getRelativePathname()), 0, -10);
            }
        }

        sort($available);

        return $available;
    }
}
