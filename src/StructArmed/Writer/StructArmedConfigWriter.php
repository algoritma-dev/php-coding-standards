<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Writer;

use Algoritma\CodingStandards\StructArmed\Detector\PlatformDetector;

final class StructArmedConfigWriter implements StructArmedConfigWriterInterface
{
    public function __construct(private readonly PlatformDetector $detector = new PlatformDetector()) {}

    /**
     * An existing file is left alone: it holds the project's own customisations.
     */
    public function writeConfigFile(?string $filename = null, bool $noDev = false): void
    {
        $filename = $filename ?: 'structarmed.php';

        if (is_file($filename)) {
            return;
        }

        file_put_contents($filename, $this->createConfigSource(\dirname($filename), $noDev));
    }

    private function createConfigSource(string $projectRoot, bool $noDev): string
    {
        $preset = $this->detector->detect($projectRoot);
        $short = substr(strrchr($preset, '\\') ?: '\\' . $preset, 1);
        $arguments = $noDev ? 'includeDev: false' : '';

        return <<<EOD
            <?php

            declare(strict_types=1);

            use {$preset};
            use Boundwize\\StructArmed\\Architecture;

            /**
             * Experimental platform preset. Customise it here, for example:
             *   ->skipRule(Boundwize\\StructArmed\\Preset\\Presets\\SolidPreset::CLASS_MUST_BE_FINAL)
             *   ->skip(['src/Legacy/'])
             * The component rules are named like {$short}::*_MUST_RESIDE_IN_NAMESPACE; extra components go in
             * new {$short}(components: [Algoritma\\CodingStandards\\StructArmed\\Component::byName(...)]).
             */
            return Architecture::define()
                ->withPreset(new {$short}({$arguments}))
            ;

            EOD;
    }
}
