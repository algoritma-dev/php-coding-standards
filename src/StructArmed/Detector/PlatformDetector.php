<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Detector;

use Algoritma\CodingStandards\StructArmed\Preset\AbstractPlatformPreset;
use Algoritma\CodingStandards\StructArmed\Preset\AkeneoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\GenericPreset;
use Algoritma\CodingStandards\StructArmed\Preset\LaravelPreset;
use Algoritma\CodingStandards\StructArmed\Preset\MagentoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\OroCommercePreset;
use Algoritma\CodingStandards\StructArmed\Preset\ShopwarePreset;
use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;
use Composer\InstalledVersions;

/**
 * Picks the platform preset from the installed packages. Oro, Akeneo and Shopware are built on Symfony, so they
 * are checked first.
 */
final class PlatformDetector
{
    /**
     * @var callable(string): bool
     */
    private $packageDetector;

    /**
     * @var callable(string): bool
     */
    private $fileExists;

    /**
     * @param (callable(string): bool)|null $packageDetector resolves whether a Composer package is installed
     * @param (callable(string): bool)|null $fileExists resolves whether a file exists
     */
    public function __construct(?callable $packageDetector = null, ?callable $fileExists = null)
    {
        $this->packageDetector = $packageDetector ?? static fn (string $package): bool => class_exists(InstalledVersions::class) && InstalledVersions::isInstalled($package);
        $this->fileExists = $fileExists ?? is_file(...);
    }

    /**
     * @return class-string<AbstractPlatformPreset>
     */
    public function detect(string $projectRoot): string
    {
        return match (true) {
            $this->isInstalled('oro/commerce') => OroCommercePreset::class,
            $this->isInstalled('akeneo/pim-community-dev') => AkeneoPreset::class,
            $this->isInstalled('shopware/core') => ShopwarePreset::class,
            $this->isInstalled('magento/framework') || ($this->fileExists)(rtrim($projectRoot, '/\\') . '/bin/magento') => MagentoPreset::class,
            $this->isInstalled('laravel/framework') => LaravelPreset::class,
            $this->isInstalled('symfony/framework-bundle') => SymfonyPreset::class,
            default => GenericPreset::class,
        };
    }

    private function isInstalled(string $package): bool
    {
        return ($this->packageDetector)($package);
    }
}
