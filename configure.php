#!/usr/bin/env php
<?php

function ask(string $question, string $default = ''): string
{
    $answer = readline($question.($default ? " ({$default})" : null).': ');

    if (! $answer) {
        return $default;
    }

    return $answer;
}

function confirm(string $question, bool $default = false): bool
{
    $answer = ask($question.' ('.($default ? 'Y/n' : 'y/N').')');

    if (! $answer) {
        return $default;
    }

    return strtolower($answer) === 'y';
}

function writeln(string $line): void
{
    echo $line.PHP_EOL;
}

function run(string $command): string
{
    return trim((string) shell_exec($command));
}

function slugify(string $subject): string
{
    return strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $subject), '-'));
}

function titleCase(string $subject): string
{
    return str_replace(' ', '', ucwords(str_replace(['-', '_'], ' ', $subject)));
}

function titleSnake(string $subject, string $replace = '_'): string
{
    return str_replace(['-', '_'], $replace, $subject);
}

function replaceInFile(string $file, array $replacements): void
{
    $contents = file_get_contents($file);

    file_put_contents(
        $file,
        str_replace(
            array_keys($replacements),
            array_values($replacements),
            $contents
        )
    );
}

function removePrefix(string $prefix, string $content): string
{
    if (str_starts_with($content, $prefix)) {
        return substr($content, strlen($prefix));
    }

    return $content;
}

function removeComposerDeps(array $names): void
{
    $data = json_decode(file_get_contents(__DIR__.'/composer.json'), true);

    foreach ($data['require-dev'] as $name => $version) {
        if (in_array($name, $names, true)) {
            unset($data['require-dev'][$name]);
        }
    }

    file_put_contents(__DIR__.'/composer.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
}

function removeReadmeParagraphs(string $file, string $tag = 'delete'): void
{
    $contents = file_get_contents($file);

    file_put_contents(
        $file,
        preg_replace("/<!--{$tag}-->.*<!--\\/{$tag}-->\\n?/s", '', $contents) ?: $contents
    );
}

function removePath(string $path): void
{
    if (is_dir($path) && ! is_link($path)) {
        foreach (array_diff(scandir($path), ['.', '..']) as $entry) {
            removePath($path.DIRECTORY_SEPARATOR.$entry);
        }

        rmdir($path);
    } elseif (file_exists($path) || is_link($path)) {
        unlink($path);
    }
}

function determineSeparator(string $path): string
{
    return str_replace('/', DIRECTORY_SEPARATOR, $path);
}

function replaceForWindows(): array
{
    return preg_split('/\\r\\n|\\r|\\n/', run('dir /S /B * | findstr /v /i .git\ | findstr /v /i vendor | findstr /v /i '.basename(__FILE__).' | findstr /r /i /M /F:/ ":author :vendor :package MyListerHub skeleton migration_table_name vendor_name vendor_slug author@domain.com"'));
}

function replaceForAllOtherOSes(): array
{
    return explode(PHP_EOL, run('grep -E -r -l -i ":author|:vendor|:package|MyListerHub|skeleton|migration_table_name|vendor_name|vendor_slug|author@domain.com" --exclude-dir=vendor --exclude-dir=node_modules ./* ./.github/* | grep -v '.basename(__FILE__)));
}

$authorName = ask('Author name', run('git config user.name'));
$authorEmail = ask('Author email', run('git config user.email'));

$usernameGuess = explode(':', run('git config remote.origin.url'))[1];
$usernameGuess = dirname($usernameGuess);
$usernameGuess = basename($usernameGuess);
$authorUsername = ask('Author username', $usernameGuess);

$packageName = ask('Package name', basename(getcwd()));
$packageSlug = slugify($packageName);
$packageSlugWithoutPrefix = removePrefix('laravel-', $packageSlug);

$className = ask('Class name', titleCase($packageName));
$description = ask('Package description', "This is my package {$packageSlug}");

$useLaravelRay = confirm('Use Ray for debugging?', true);
$useFrontend = confirm('Include the Vue frontend (Tailwind + shadcn-vue plugin)?', true);
$setupRepo = confirm('Apply the shared GitHub repo settings (scripts/setup-repo.sh)?', true);

writeln('------');
writeln("Author     : {$authorName} ({$authorUsername}, {$authorEmail})");
writeln("Package    : {$packageSlug} <{$description}>");
writeln("Namespace  : MyListerHub\\{$className}");
writeln("Class Name : {$className}");
writeln('---');
writeln('Packages & Utilities');
writeln('Use Ray App          : '.($useLaravelRay ? 'yes' : 'no'));
writeln('Vue frontend         : '.($useFrontend ? 'yes' : 'no'));
writeln('Repo settings        : '.($setupRepo ? 'yes' : 'no'));
writeln('------');

writeln('This script will replace the above values in all relevant files in the project directory.');

if (! confirm('Modify files?', true)) {
    exit(1);
}

$files = (str_starts_with(strtoupper(PHP_OS), 'WIN') ? replaceForWindows() : replaceForAllOtherOSes());

foreach ($files as $file) {
    replaceInFile($file, [
        ':author_name' => $authorName,
        ':author_username' => $authorUsername,
        'author@domain.com' => $authorEmail,
        ':package_name' => $packageName,
        ':package_slug' => $packageSlug,
        ':package_slug_without_prefix' => $packageSlugWithoutPrefix,
        'Skeleton' => $className,
        'skeleton' => $packageSlug,
        'migration_table_name' => titleSnake($packageSlug),
        'variable' => lcfirst($className),
        ':package_description' => $description,
    ]);

    match (true) {
        str_contains($file, determineSeparator('src/Skeleton.php')) => rename($file, determineSeparator('./src/'.$className.'.php')),
        str_contains($file, determineSeparator('src/SkeletonServiceProvider.php')) => rename($file, determineSeparator('./src/'.$className.'ServiceProvider.php')),
        str_contains($file, determineSeparator('src/Facades/Skeleton.php')) => rename($file, determineSeparator('./src/Facades/'.$className.'.php')),
        str_contains($file, determineSeparator('src/Commands/SkeletonCommand.php')) => rename($file, determineSeparator('./src/Commands/'.$className.'Command.php')),
        str_contains($file, determineSeparator('database/migrations/create_skeleton_table.php.stub')) => rename($file, determineSeparator('./database/migrations/create_'.titleSnake($packageSlugWithoutPrefix).'_table.php.stub')),
        str_contains($file, determineSeparator('config/skeleton.php')) => rename($file, determineSeparator('./config/'.$packageSlugWithoutPrefix.'.php')),
        str_contains($file, 'README.md') => removeReadmeParagraphs($file),
        default => [],
    };
}

// The workflows call private FmTod reusable workflows, which the public skeleton repo cannot run.
@mkdir(__DIR__.'/.github/workflows');
foreach (glob(__DIR__.'/.github/package-workflows/*.yml') as $workflow) {
    rename($workflow, __DIR__.'/.github/workflows/'.basename($workflow));
}
@rmdir(__DIR__.'/.github/package-workflows');

if (! $useLaravelRay) {
    removeComposerDeps(['spatie/laravel-ray']);
}

if (! $useFrontend) {
    $frontend = ['package.json', 'bun.lock', 'node_modules', 'vite.config.ts', 'tsconfig.json', 'tsconfig.app.json', 'tsconfig.node.json',
        'components.json', 'commitlint.config.ts', '.vite-hooks', 'dist', 'resources/js', 'resources/css'];
    array_map(fn (string $path) => removePath(__DIR__.'/'.$path), $frontend);
    removeReadmeParagraphs(__DIR__.'/README.md', 'frontend');
} else {
    replaceInFile(__DIR__.'/README.md', ["<!--frontend-->\n" => '', "<!--/frontend-->\n" => '']);
    passthru('bun install', $bunExit);
    $bunExit === 0 || writeln('`bun install` failed; run it later to install the frontend and its git hooks.');
}

confirm('Execute `composer install` and run tests?') && run('composer install && composer test');

$setupRepo && passthru('bash '.escapeshellarg(__DIR__.'/scripts/setup-repo.sh'));

confirm('Let this script delete itself?', true) && unlink(__FILE__);
