<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Writer;

use Algoritma\CodingStandards\StructArmed\Detector\PlatformDetector;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriter;
use Boundwize\StructArmed\Preset\PresetInterface;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class StructArmedConfigWriterTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/' . uniqid('structarmed', true) . '.php';
    }

    protected function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testWritesConfigWithDetectedPreset(): void
    {
        $this->writer(['symfony/framework-bundle'])->writeConfigFile($this->file);
        $content = (string) file_get_contents($this->file);

        self::assertStringContainsString('use Algoritma\CodingStandards\StructArmed\Preset\SymfonyPreset;', $content);
        self::assertStringContainsString('->withPreset(new SymfonyPreset())', $content);
        self::assertStringContainsString('skipRule(', $content);
    }

    public function testWritesGenericPresetWhenNothingIsDetected(): void
    {
        $this->writer([])->writeConfigFile($this->file);

        self::assertStringContainsString('->withPreset(new GenericPreset())', (string) file_get_contents($this->file));
    }

    public function testNoDevOptionExcludesAutoloadDevPaths(): void
    {
        $this->writer(['laravel/framework'])->writeConfigFile($this->file, true);

        self::assertStringContainsString('->withPreset(new LaravelPreset(includeDev: false))', (string) file_get_contents($this->file));
    }

    public function testDoesNotOverwriteExistingFile(): void
    {
        file_put_contents($this->file, 'keep me');

        $this->writer(['symfony/framework-bundle'])->writeConfigFile($this->file);

        self::assertSame('keep me', file_get_contents($this->file));
    }

    /**
     * @param list<string> $installed
     */
    private function writer(array $installed): StructArmedConfigWriter
    {
        return new StructArmedConfigWriter(new PlatformDetector(
            static fn (string $package): bool => \in_array($package, $installed, true),
            static fn (string $path): bool => false,
        ));
    }
}
