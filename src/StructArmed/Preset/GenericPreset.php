<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

/**
 * Shared presets only, for projects of no known platform. Experimental.
 */
final class GenericPreset extends AbstractPlatformPreset
{
    public function platformName(): string
    {
        return 'generic';
    }

    protected function platformComponents(): array
    {
        return [];
    }
}
