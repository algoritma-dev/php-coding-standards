<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Detector;

use Algoritma\CodingStandards\StructArmed\Detector\PlatformDetector;
use Algoritma\CodingStandards\StructArmed\Preset\AkeneoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\GenericPreset;
use Algoritma\CodingStandards\StructArmed\Preset\LaravelPreset;
use Algoritma\CodingStandards\StructArmed\Preset\MagentoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\OroCommercePreset;
use Algoritma\CodingStandards\StructArmed\Preset\ShopwarePreset;
use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;
use Boundwize\StructArmed\Preset\PresetInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class PlatformDetectorTest extends TestCase
{
    /**
     * @param list<string> $installed
     */
    #[DataProvider('platformProvider')]
    public function testDetect(array $installed, string $expected): void
    {
        $detector = new PlatformDetector(
            static fn (string $package): bool => \in_array($package, $installed, true),
            static fn (string $path): bool => false,
        );

        self::assertSame($expected, $detector->detect('/project'));
    }

    /**
     * @return \Generator<string, array{list<string>, class-string}>
     */
    public static function platformProvider(): \Generator
    {
        yield 'symfony' => [['symfony/framework-bundle'], SymfonyPreset::class];
        yield 'laravel' => [['laravel/framework'], LaravelPreset::class];
        yield 'oro wins over symfony' => [['symfony/framework-bundle', 'oro/commerce'], OroCommercePreset::class];
        yield 'akeneo wins over symfony' => [['symfony/framework-bundle', 'akeneo/pim-community-dev'], AkeneoPreset::class];
        yield 'shopware wins over symfony' => [['symfony/framework-bundle', 'shopware/core'], ShopwarePreset::class];
        yield 'magento package' => [['magento/framework'], MagentoPreset::class];
        yield 'nothing known' => [['phpunit/phpunit'], GenericPreset::class];
    }

    public function testMagentoDetectedFromBinMagentoOnly(): void
    {
        $seen = [];
        $detector = new PlatformDetector(
            static fn (string $package): bool => false,
            static function (string $path) use (&$seen): bool {
                $seen[] = $path;

                return $path === '/project/bin/magento';
            },
        );

        self::assertSame(MagentoPreset::class, $detector->detect('/project'));
        self::assertContains('/project/bin/magento', $seen);
    }
}
