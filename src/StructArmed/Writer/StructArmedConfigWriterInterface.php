<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Writer;

interface StructArmedConfigWriterInterface
{
    public function writeConfigFile(?string $filename = null, bool $noDev = false): void;
}
