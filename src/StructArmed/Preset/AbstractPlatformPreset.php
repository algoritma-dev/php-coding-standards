<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\AutoloadPathProvider;
use Algoritma\CodingStandards\StructArmed\Component;
use Algoritma\CodingStandards\StructArmed\Rule\MustResideInRule;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\Preset;
use Boundwize\StructArmed\Preset\PresetInterface;

/**
 * Base of the platform presets (experimental): the shared StructArmed presets, the layers of the platform
 * and, for every component, a rule that checks the class lives in the expected namespace.
 *
 * Rule keys are "<platform>.<component>.must_reside_in_namespace": skip or replace them from structarmed.php.
 */
abstract class AbstractPlatformPreset implements PresetInterface
{
    /**
     * @param list<Component> $components added to the platform ones; same name replaces the platform component
     * @param list<string> $sourcePaths analysed in addition to the platform and Composer autoload paths
     * @param bool $includeDev false leaves the Composer autoload-dev paths out (the --no-dev option)
     */
    public function __construct(
        private readonly array $components = [],
        private readonly array $sourcePaths = [],
        private readonly bool $includeDev = true,
    ) {}

    public static function ruleKey(string $platform, Component $component): string
    {
        return \sprintf('%s.%s.must_reside_in_namespace', $platform, $component->slug());
    }

    abstract public function platformName(): string;

    public function apply(Architecture $architecture): void
    {
        $paths = $this->sourcePaths();

        $architecture->withPresets(
            Preset::PSR4(sourcePaths: $paths),
            Preset::PER(sourcePaths: $paths),
            Preset::YAGNI(sourcePaths: $paths),
            Preset::CODEQUALITY(sourcePaths: $paths),
            Preset::STABILITY(sourcePaths: $paths),
            Preset::SOLID(sourcePaths: $paths),
            Preset::KISS(sourcePaths: $paths),
        );

        foreach ($this->layers() as $name => $path) {
            $architecture->layer($name, $path);
        }

        if ($this->ruleset() !== []) {
            $architecture->ruleset($this->ruleset());
        }

        foreach ($this->mergedComponents() as $component) {
            $architecture->rule(self::ruleKey($this->platformName(), $component), new MustResideInRule($component));
        }
    }

    /**
     * @return list<Component>
     */
    abstract protected function platformComponents(): array;

    /**
     * @return list<string>
     */
    protected function platformSourcePaths(): array
    {
        return [];
    }

    /**
     * @return array<string, string|list<string>> layer name => path
     */
    protected function layers(): array
    {
        return [];
    }

    /**
     * @return array<string, list<string>> layer name => layers it may depend on
     */
    protected function ruleset(): array
    {
        return [];
    }

    /**
     * Null lets StructArmed use the Composer autoload paths; explicit paths are merged with them.
     *
     * @return list<string>|null
     */
    protected function sourcePaths(): ?array
    {
        $extra = [...$this->platformSourcePaths(), ...$this->sourcePaths];

        if ($extra === [] && $this->includeDev) {
            return null;
        }

        return array_values(array_unique([...$this->composerPaths(), ...$extra]));
    }

    /**
     * @return list<Component>
     */
    private function mergedComponents(): array
    {
        $byName = [];
        foreach ([...$this->platformComponents(), ...$this->components] as $component) {
            $byName[$component->name] = $component;
        }

        return array_values($byName);
    }

    /**
     * @return list<string>
     */
    private function composerPaths(): array
    {
        try {
            return array_values((new AutoloadPathProvider(null, null, $this->includeDev))->getPaths());
        } catch (\RuntimeException) {
            return [];
        }
    }
}
