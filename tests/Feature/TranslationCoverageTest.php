<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;

it('defines every translation key used in the code in English', function () {
    $parser = (new ParserFactory)->createForNewestSupportedVersion();
    $finder = new NodeFinder;
    $compiler = app('blade.compiler');
    $keys = [];

    foreach ([app_path(), resource_path('views')] as $directory) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $source = $compiler->compileString($source);
            }

            foreach ($finder->findInstanceOf($parser->parse($source), FuncCall::class) as $call) {
                $argument = $call->args[0]->value ?? null;

                if ($call->name instanceof Name
                    && in_array($call->name->toString(), ['__', 'trans_choice'], true)
                    && $argument instanceof String_
                    && ! str_contains($argument->value, ' ')) {
                    $keys[$argument->value] = $file->getFilename();
                }
            }
        }
    }

    expect($keys)->not->toBeEmpty()
        ->and(array_filter($keys, fn (string $file, string $key) => ! Lang::hasForLocale($key, 'en'), ARRAY_FILTER_USE_BOTH))->toBe([]);
});

it('keeps the keys and placeholders of the English text in each language', function (string $locale) {
    $placeholders = function (string $text): array {
        preg_match_all('/(?<!\w):[a-z_][a-z_0-9]*/', $text, $matches);

        return collect($matches[0])->unique()->sort()->values()->all();
    };

    foreach (glob(lang_path("{$locale}/*.php")) as $path) {
        $group = basename($path, '.php');
        $english = Arr::dot(require lang_path("en/{$group}.php"));

        foreach (Arr::dot(require $path) as $key => $text) {
            expect($english)->toHaveKey($key)
                ->and($placeholders($text))->toBe($placeholders($english[$key]), "{$locale}/{$group}.{$key}");
        }
    }
})->with(fn () => array_diff(array_map('basename', glob(dirname(__DIR__, 2).'/lang/*', GLOB_ONLYDIR)), ['en']));
