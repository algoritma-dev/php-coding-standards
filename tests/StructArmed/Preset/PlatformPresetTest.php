<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Algoritma\CodingStandards\StructArmed\Preset\AbstractPlatformPreset;
use Algoritma\CodingStandards\StructArmed\Preset\GenericPreset;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Preset\Presets\KissPreset;
use Boundwize\StructArmed\Preset\Presets\Psr4Preset;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Boundwize\StructArmed\Rule\RuleInterface;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class PlatformPresetTest extends TestCase
{
    private const CONTROLLER_KEY = 'demo.controller.must_reside_in_namespace';

    public function testRuleKeyUsesPlatformAndComponentSlug(): void
    {
        self::assertSame(
            'demo.form_type.must_reside_in_namespace',
            AbstractPlatformPreset::ruleKey('demo', Component::byName('Form type', '/X$/', '/Y/'))
        );
    }

    public function testApplyRegistersSharedPresetsAndOneRulePerComponent(): void
    {
        $architecture = Architecture::define()->withPreset($this->preset());
        $rules = $architecture->getRules();

        foreach ([Psr4Preset::CLASSES_MUST_MATCH_COMPOSER, SolidPreset::CLASS_MUST_BE_FINAL, KissPreset::METHOD_MAX_NESTING_DEPTH, self::CONTROLLER_KEY, 'demo.entity.must_reside_in_namespace'] as $key) {
            self::assertArrayHasKey($key, $rules);
        }
    }

    public function testLayersAndRulesetAreRegistered(): void
    {
        $architecture = Architecture::define()->withPreset($this->preset());

        self::assertSame('src/Controller/', $architecture->getLayers()['Controller']);
        self::assertSame(['Controller' => ['Entity']], $architecture->getRuleset());
    }

    public function testConstructorComponentReplacesPlatformComponentWithSameName(): void
    {
        $replacement = Component::byName('Controller', '/Foo$/', '/\\\Controller\\\/');
        $architecture = Architecture::define()->withPreset($this->preset(components: [$replacement]));
        $rule = $architecture->getRules()[self::CONTROLLER_KEY];

        self::assertInstanceOf(RuleInterface::class, $rule);
        self::assertTrue($rule->appliesTo($this->node('App\Foo')));
        self::assertFalse($rule->appliesTo($this->node('App\Bar')));
    }

    public function testConstructorAddsComponentWithNewName(): void
    {
        $extra = Component::byName('Listener', '/Listener$/', '/\\\Listener\\\/');
        $architecture = Architecture::define()->withPreset($this->preset(components: [$extra]));

        self::assertArrayHasKey('demo.listener.must_reside_in_namespace', $architecture->getRules());
        self::assertArrayHasKey(self::CONTROLLER_KEY, $architecture->getRules());
    }

    public function testSkipRuleSilencesComponentRule(): void
    {
        $architecture = Architecture::define()->withPreset($this->preset())->skipRule(self::CONTROLLER_KEY);

        self::assertContains(self::CONTROLLER_KEY, $architecture->getSkippedRuleKeys());
    }

    public function testExplicitSourcePathsAreMergedWithComposerPaths(): void
    {
        $preset = $this->preset(sourcePaths: ['custom/']);

        self::assertContains('custom/', $preset->resolvedSourcePaths());
        self::assertContains('src/', $preset->resolvedSourcePaths());
    }

    public function testWithoutDevPathsAreExplicitAndExcludeAutoloadDev(): void
    {
        $paths = $this->preset(includeDev: false)->resolvedSourcePaths();

        self::assertNotNull($paths);
        self::assertContains('src/', $paths);
        self::assertNotContains('tests/', $paths);
    }

    public function testNoExplicitPathsMeansComposerDiscovery(): void
    {
        self::assertNull($this->preset()->resolvedSourcePaths());
    }

    public function testGenericPresetAppliesOnlySharedPresets(): void
    {
        $architecture = Architecture::define()->withPreset(new GenericPreset());

        self::assertArrayHasKey(SolidPreset::CLASS_MUST_BE_FINAL, $architecture->getRules());
        self::assertSame([], $architecture->getRuleset());
        self::assertSame('generic', (new GenericPreset())->platformName());
    }

    /**
     * @param list<Component> $components
     * @param list<string> $sourcePaths
     */
    private function preset(array $components = [], array $sourcePaths = [], bool $includeDev = true): DemoPreset
    {
        return new DemoPreset($components, $sourcePaths, $includeDev);
    }

    private function node(string $className): ClassNode
    {
        return new ClassNode(
            className: $className,
            file: '/tmp/x.php',
            line: 1,
            layer: null,
            extends: null,
            isAbstract: false,
            isFinal: false,
            isInterface: false,
            isReadonly: false,
        );
    }
}
