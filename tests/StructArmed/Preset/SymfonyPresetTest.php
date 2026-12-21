<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;
use Boundwize\StructArmed\Analyser\Analyser;
use Boundwize\StructArmed\Analyser\AnalyserOptions;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Boundwize\StructArmed\Rule\RuleViolation;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class SymfonyPresetTest extends TestCase
{
    public function testApplyRegistersEverySharedPresetAndEveryComponentRule(): void
    {
        $rules = Architecture::define()->withPreset(new SymfonyPreset())->getRules();

        self::assertArrayHasKey(SolidPreset::CLASS_MUST_BE_FINAL, $rules);
        foreach ($this->componentKeys() as $key) {
            self::assertArrayHasKey($key, $rules);
        }
    }

    public function testEveryComponentRuleHasAPublicKeyConstant(): void
    {
        $registered = array_filter(
            array_keys(Architecture::define()->withPreset(new SymfonyPreset())->getRules()),
            static fn (string $key): bool => str_starts_with($key, 'symfony.'),
        );

        self::assertEqualsCanonicalizing($this->componentKeys(), array_values($registered));
        self::assertCount(7, $registered);
    }

    public function testControllerOutsideControllerNamespaceIsReported(): void
    {
        $violations = $this->violationsFor(SymfonyPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE);

        self::assertCount(1, $violations);
        self::assertSame('App\Misplaced\HomePage', $violations[0]->className);
    }

    public function testSkipRuleSilencesComponent(): void
    {
        $violations = $this->violationsFor(SymfonyPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE, skip: true);

        self::assertSame([], $violations);
    }

    /**
     * @return list<string>
     */
    private function componentKeys(): array
    {
        return [
            SymfonyPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::ENTITY_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::REPOSITORY_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::COMMAND_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::EVENT_SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::MESSAGE_HANDLER_MUST_RESIDE_IN_NAMESPACE,
            SymfonyPreset::FORM_TYPE_MUST_RESIDE_IN_NAMESPACE,
        ];
    }

    /**
     * @return list<RuleViolation>
     */
    private function violationsFor(string $ruleKey, bool $skip = false): array
    {
        $architecture = Architecture::define()->withPreset(new SymfonyPreset(sourcePaths: ['src/']));
        if ($skip) {
            $architecture->skipRule($ruleKey);
        }

        $collection = (new Analyser(__DIR__ . '/../Fixtures/symfony'))->analyse($architecture, [], null, AnalyserOptions::sequential());

        return array_values(array_filter(
            iterator_to_array($collection),
            static fn (RuleViolation $violation): bool => $violation->ruleKey === $ruleKey,
        ));
    }
}
