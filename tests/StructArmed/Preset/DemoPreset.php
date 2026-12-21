<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Algoritma\CodingStandards\StructArmed\Preset\AbstractPlatformPreset;

final class DemoPreset extends AbstractPlatformPreset
{
    public function platformName(): string
    {
        return 'demo';
    }

    /**
     * @return list<string>|null
     */
    public function resolvedSourcePaths(): ?array
    {
        return $this->sourcePaths();
    }

    protected function platformComponents(): array
    {
        return [
            Component::byName('Controller', '/Controller$/', '/\\\Controller\\\/'),
            Component::byAttribute('Entity', ['Doctrine\ORM\Mapping\Entity'], '/\\\Entity\\\/'),
        ];
    }

    protected function layers(): array
    {
        return ['Controller' => 'src/Controller/'];
    }

    protected function ruleset(): array
    {
        return ['Controller' => ['Entity']];
    }
}
