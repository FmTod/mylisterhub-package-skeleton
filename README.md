# :package_name

:package_description

<!--delete-->
---
This repo can be used to scaffold a Laravel package. Follow these steps to get started:

```bash
gh repo create FmTod/<name> --private --template FmTod/mylisterhub-package-skeleton --clone
cd <name>
php ./configure.php
```

`configure.php` replaces the placeholders, enables the CI/release workflows, and asks whether to keep the Vue frontend (dropping it removes its files and the commit hooks) and whether to apply the shared repo settings: merge options, Main Branch ruleset, Actions and team access via `scripts/setup-repo.sh`. That script comes from `FmTod/mylisterhub-repo-template`; see its README for the optional PR Agent and Open Code Review workflows. Releases are cut by release-please from conventional commits.
---
<!--/delete-->
This is where your description should go. Limit it to a paragraph or two. Consider adding a small example.

## Installation

You can install the package via composer:

```bash
composer require mylisterhub/:package_slug
```

You can publish and run the migrations with:

```bash
php artisan vendor:publish --tag=":package_slug-migrations"
php artisan migrate
```

You can publish the config file with:

```bash
php artisan vendor:publish --tag=":package_slug-config"
```

This is the contents of the published config file:

```php
return [
];
```

Optionally, you can publish the views using

```bash
php artisan vendor:publish --tag=":package_slug-views"
```

## Usage

```php
$variable = new MyListerHub\Skeleton();
echo $variable->echoPhrase('Hello, MyListerHub!');
```

<!--frontend-->
## Frontend

Vue components ship as a Vue plugin built into `dist/` (committed, since the host app imports it from `vendor/`). They use Tailwind and [shadcn-vue](https://www.shadcn-vue.com) over the host app's design tokens; `vue`, `reka-ui` and the other `peerDependencies` come from the host app and are never bundled.

```bash
bun run build                           # dist/plugin.js + dist/plugin.css
bunx shadcn-vue@latest add button       # adds to resources/js/components/ui
bun run check                           # Vite+ format + lint
bun run type-check
```

In the host app:

```ts
import Plugin from '$/mylisterhub/:package_slug';
import '$/mylisterhub/:package_slug/dist/plugin.css';

app.use(Plugin);
```

<!--/frontend-->
## Testing

```bash
composer test
composer analyse
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Contributing

Please see [CONTRIBUTING](https://github.com/FmTod) for guidelines and details.

## Security Vulnerabilities

Please review [our security policy](../../security/policy) on how to report security vulnerabilities.

## Credits

- [:author_name](https://github.com/:author_username)
- [All Contributors](../../contributors)

## License

MyListerHub Proprietary License. Please see [License File](LICENSE.md) for more information.
