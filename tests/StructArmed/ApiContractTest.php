<?php

declare(strict_types=1);

/*
 * Contract with boundwize/structarmed 0.24 (verified against vendor sources):
 * - Boundwize\StructArmed\Rule\RuleInterface: appliesTo(ClassNode): bool, evaluate(ClassNode): ?RuleViolation
 * - Boundwize\StructArmed\Analyser\ClassNode: public readonly string $className (FQCN), bool $isInterface,
 *   list<string> $attributes, hasAttribute(), extendsClass(), implementsInterface(), nameMatches($regex, isFullName: true)
 * - Boundwize\StructArmed\Rule\RuleViolation(message:, file:, line:, className:, layer:)
 * - Matchers: LayerMatcher\Matchers\AncestorMatcher(string ...$ancestors), AttributeMatcher(string ...$attributes), ->matches(ClassNode)
 * - Architecture: rule(key, rule), replaceRule(key, rule), skipRule(key), withPreset(), layer(name, path)
 * - Analyser: new Analyser($basePath))->analyse($architecture, [], null, AnalyserOptions::sequential()): RuleViolationCollection (iterable)
 * - Shared presets: Preset::PSR4|PER|YAGNI|CODEQUALITY|STABILITY|SOLID|KISS(sourcePaths: ?list<string>); null = Composer-discovered paths
 */

namespace Algoritma\CodingStandardsTest\StructArmed;

use Boundwize\StructArmed\Analyser\Analyser;
use Boundwize\StructArmed\Analyser\AnalyserOptions;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\LayerMatcher\Matchers\AncestorMatcher;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Rule\RuleInterface;
use Boundwize\StructArmed\Rule\RuleViolation;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class ApiContractTest extends TestCase
{
    private const KEY = 'spike.custom';

    public function testPresetCanRegisterCustomRule(): void
    {
        $architecture = Architecture::define()->layer('Source', 'src/')->withPreset($this->spikePreset());

        $violations = $this->analyse($architecture);

        self::assertCount(1, $violations);
        self::assertSame(self::KEY, $violations[0]->ruleKey);
    }

    public function testSkipAndReplaceWorkOnCustomRuleKey(): void
    {
        $skipped = Architecture::define()->layer('Source', 'src/')->withPreset($this->spikePreset())->skipRule(self::KEY);
        self::assertCount(0, $this->analyse($skipped));

        $replaced = Architecture::define()->layer('Source', 'src/')->withPreset($this->spikePreset())
            ->replaceRule(self::KEY, $this->rule(static fn (): bool => false));
        self::assertCount(0, $this->analyse($replaced));
    }

    public function testClassNodeExposesWhatTheRuleNeeds(): void
    {
        /** @var \ArrayObject<string, mixed> $seen */
        $seen = new \ArrayObject();
        $rule = new class($seen) implements RuleInterface {
            /**
             * @param \ArrayObject<string, mixed> $seen
             */
            public function __construct(private readonly \ArrayObject $seen) {}

            public function appliesTo(ClassNode $classNode): bool
            {
                return $classNode->className === 'App\Misplaced\Thing';
            }

            public function evaluate(ClassNode $classNode): ?RuleViolation
            {
                $this->seen->exchangeArray([
                    'fqcn' => $classNode->className,
                    'attributes' => $classNode->attributes,
                    'interface' => $classNode->isInterface,
                    'ancestor' => (new AncestorMatcher('App\Base'))->matches($classNode),
                ]);

                return null;
            }
        };

        $architecture = Architecture::define()->layer('Source', 'src/')->rule('spike.seen', $rule);
        $this->analyse($architecture);

        self::assertSame('App\Misplaced\Thing', $seen['fqcn']);
        self::assertSame(['App\Marker'], $seen['attributes']);
        self::assertFalse($seen['interface']);
        self::assertTrue($seen['ancestor']);
    }

    /**
     * @return list<RuleViolation>
     */
    private function analyse(Architecture $architecture): array
    {
        $collection = (new Analyser(__DIR__ . '/Fixtures/spike'))->analyse($architecture, [], null, AnalyserOptions::sequential());

        return array_values(iterator_to_array($collection));
    }

    private function spikePreset(): PresetInterface
    {
        $rule = $this->rule(static fn (ClassNode $n): bool => (new AncestorMatcher('App\Base'))->matches($n));

        return new class($rule) implements PresetInterface {
            public function __construct(private readonly RuleInterface $rule) {}

            public function apply(Architecture $architecture): void
            {
                $architecture->rule('spike.custom', $this->rule);
            }
        };
    }

    private function rule(callable $applies): RuleInterface
    {
        return new class($applies) implements RuleInterface {
            /**
             * @var callable
             */
            private $applies;

            public function __construct(callable $applies)
            {
                $this->applies = $applies;
            }

            public function appliesTo(ClassNode $classNode): bool
            {
                return ($this->applies)($classNode);
            }

            public function evaluate(ClassNode $classNode): RuleViolation
            {
                return new RuleViolation('spike', $classNode->file, $classNode->line, $classNode->className);
            }
        };
    }
}
