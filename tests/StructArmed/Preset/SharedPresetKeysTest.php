<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Preset\Presets\CodeQualityPreset;
use Boundwize\StructArmed\Preset\Presets\KissPreset;
use Boundwize\StructArmed\Preset\Presets\PerPreset;
use Boundwize\StructArmed\Preset\Presets\Psr4Preset;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Boundwize\StructArmed\Preset\Presets\StabilityPreset;
use Boundwize\StructArmed\Preset\Presets\YagniPreset;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/**
 * Documents the rule keys of the shared presets that projects are told to skip or replace, and fails when a
 * StructArmed release removes or renames one.
 */
#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class SharedPresetKeysTest extends TestCase
{
    #[DataProvider('keyProvider')]
    public function testKeyConstantExists(string $constant, string $expectedKey): void
    {
        self::assertTrue(\defined($constant), $constant . ' no longer exists');
        self::assertSame($expectedKey, \constant($constant));
    }

    /**
     * @return \Generator<string, array{string, string}>
     */
    public static function keyProvider(): \Generator
    {
        yield 'psr4 classes' => [Psr4Preset::class . '::CLASSES_MUST_MATCH_COMPOSER', 'psr4.classes.must_match_composer'];
        yield 'per enum cases' => [PerPreset::class . '::ENUM_CASES_MUST_BE_PASCAL_CASE', 'per.enum_cases.must_be_pascal_case'];
        yield 'yagni interface' => [YagniPreset::class . '::INTERFACE_MUST_BE_USED', 'yagni.interface.must_be_used'];
        yield 'code quality static closures' => [CodeQualityPreset::class . '::ANONYMOUS_FUNCTIONS_MUST_BE_STATIC', 'code_quality.anonymous_functions.must_be_static'];
        yield 'stability internal' => [StabilityPreset::class . '::API_MAY_NOT_BE_INTERNAL', 'stability.api.may_not_be_internal'];
        yield 'solid final' => [SolidPreset::class . '::CLASS_MUST_BE_FINAL', 'solid.class.must_be_final'];
        yield 'kiss nesting' => [KissPreset::class . '::METHOD_MAX_NESTING_DEPTH', 'kiss.method.max_nesting_depth'];
    }
}
