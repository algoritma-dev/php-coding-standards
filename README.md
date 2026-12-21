# Algoritma PHP Coding Standard

| Version | PHP version supported |
|-------- |-----------------------|
| 3.0     | >= 8.1                |

## Installation

To install the coding standard, run the following command:

```
$ composer require --dev algoritma/php-coding-standards
```

When you install it, a plugin will ask you some questions to setup your project automatically.

The installer will add the `.php-cs-fixer.dist.php`, `rector.php`, `phpstan.neon` and `phpstan-algoritma-config.php` files in your project root directory. You can then edit them manually if you need to make any changes.

The CS config will be configured to find your project files using composer autoload sources. Only `psr-0`, `psr-4` and `classmap` autoloads are supported.

In a Magento project (a `bin/magento` file in the project root) the `generated/` directory is left out, because Magento writes it at runtime. If its `composer.json` has no `php` requirement, `rector.php` sets the PHP version explicitly to the one running composer, as `withPhpSets()` would stop without it.

The installer will also add these scripts in your `composer.json`;

```json
"scripts": {
    "cs-check": "php-cs-fixer fix --dry-run --diff",
    "cs-fix": "php-cs-fixer fix --diff",
    "rector-check": "rector process --dry-run",
    "rector-fix": "rector process",
    "phpstan": "phpstan analyze --memory-limit=-1"
}
```

Optional scripts, added only when the tool is detected:

* `structarmed` (`structarmed analyse`) when [StructArmed](#structarmed-experimental) is installed;
* `upgrade-toolkit-check` / `upgrade-toolkit-fix` in an OroCommerce project (`oro/commerce`), to be used with `oro/upgrade-toolkit`.

## Usage

To start code style check:

```
$ composer cs-check
```

To automatically fix code style:

```
$ composer cs-fix
```

To automatically check for refactor:

```
$ composer rector-check
```

To automatically refactor fix:

```
$ composer rector-fix
```

To run static analisys check:

```
$ composer phpstan
```

To check the architecture (needs [StructArmed](#structarmed-experimental)):

```
$ composer structarmed
```

## Configuration Generation

If you need to regenerate the default configuration files, use the following commands:

To regenerate the default `.php-cs-fixer.dist.php` configuration:

```
$ composer algoritma-cs-create-config
```

```
$ composer algoritma-cs-create-config --help

Usage:
  algoritma-cs-create-config [options]

Options:
      --no-dev                   Do not include autoload-dev directories
      --no-risky                 Do not include risky rules
```

To regenerate the default `rector.php` configuration:

```
$ composer algoritma-rector-create-config
```

```
$ composer algoritma-rector-create-config --help

Usage:
  algoritma-rector-create-config [options]

Options:
      --no-dev                   Do not include autoload-dev directories
```

To regenerate the default `phpstan.neon` (and `phpstan-algoritma-config.php`) configuration:

```
$ composer algoritma-phpstan-create-config
```

```
$ composer algoritma-phpstan-create-config --help

Usage:
  algoritma-phpstan-create-config [options]

Options:
      --no-dev                   Do not include autoload-dev directories
```

To write the default `structarmed.php` configuration (PHP >= 8.2, see [StructArmed](#structarmed-experimental)):

```
$ composer algoritma-structarmed-create-config
```

```
$ composer algoritma-structarmed-create-config --help

Usage:
  algoritma-structarmed-create-config [options]

Options:
      --no-dev                   Do not include autoload-dev directories
```

## StructArmed (experimental)

[StructArmed](https://boundwize.github.io/structarmed/) checks the architecture of your code: which layer may use which, coding style (PSR-4, PER, YAGNI, CODEQUALITY, STABILITY, SOLID, KISS) and **in which namespace each kind of class must live** (controllers, entities, observers, ...).

It needs PHP >= 8.2 and is optional:

```
$ composer require --dev boundwize/structarmed
$ composer algoritma-structarmed-create-config
$ vendor/bin/structarmed analyse
```

The installer does the same when StructArmed is already installed, and adds the `structarmed` script to your `composer.json`. The command writes `structarmed.php` with the preset of the platform it detects from the installed packages (an existing file is never overwritten; pass `--no-dev` to the command to leave out autoload-dev directories):

| Platform | Preset | Detected from |
|----------|--------|---------------|
| OroCommerce | `OroCommercePreset` | `oro/commerce` |
| Akeneo | `AkeneoPreset` | `akeneo/pim-community-dev` |
| Shopware | `ShopwarePreset` | `shopware/core` |
| Magento | `MagentoPreset` | `magento/framework` or `bin/magento` |
| Laravel | `LaravelPreset` | `laravel/framework` |
| Symfony | `SymfonyPreset` | `symfony/framework-bundle` |
| other | `GenericPreset` (shared presets only) | |

**The presets are experimental**: the component tables are drafts based on each platform's conventions and are not validated on real projects yet. Report false positives, and switch off what does not fit.

Customize `structarmed.php` in your project:

```php
use Algoritma\CodingStandards\StructArmed\Component;
use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

return Architecture::define()
    ->withPreset(new SymfonyPreset(
        // add a component, or replace a platform one with the same name
        components: [Component::byAncestor('Voter', [VoterInterface::class], '/\\\\Security\\\\Voter\\\\/')],
        // analysed in addition to the platform and Composer autoload paths
        sourcePaths: ['lib/'],
    ))
    ->skipRule(SymfonyPreset::REPOSITORY_MUST_RESIDE_IN_NAMESPACE) // every component rule has a constant
    ->skipRule(SolidPreset::CLASS_MUST_BE_FINAL)                  // so do the shared presets' rules
    ->skip(['src/Legacy/']);
```

A component is recognized by name (`Component::byName`, a regex on the fully qualified class name), by ancestor class or interface (`byAncestor`) or by attribute (`byAttribute`), and must live in a namespace matching the given regex.

## Main Dependencies

This project relies on the following tools to enforce coding standards:

*   [PHP-CS-Fixer](https://github.com/FriendsOfPHP/PHP-CS-Fixer)
*   [Rector](https://github.com/rectorphp/rector)
*   [PHPStan](https://github.com/phpstan/phpstan)
*   [StructArmed](https://boundwize.github.io/structarmed/) (optional, experimental)

## Configuration

For more information on how to configure the tools, please refer to their official documentation.

## Risky rules (PHP-CS-Fixer)

Risky rules may be unstable, and cause unintended behavioral changes to your code. If you want to add these rules, you can create your own `.php-cs-fixer.php`
configuration:

```php
<?php

/** @var \PhpCsFixer\Config $config */
$config = include __DIR__ . '/.php-cs-fixer.dist.php';

$rulesProvider = new Algoritma\CodingStandards\Rules\CompositeRulesProvider([
    new Algoritma\CodingStandards\Rules\DefaultRulesProvider(),
    new Algoritma\CodingStandards\Rules\RiskyRulesProvider(),
    new Algoritma\CodingStandards\Rules\ArrayRulesProvider([
        // additional rules or rules to override
    ]),
]);

$config->setRules($rulesProvider->getRules());

return $config;

```
