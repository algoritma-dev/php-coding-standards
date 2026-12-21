<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\Composer;

use Algoritma\CodingStandards\Composer\CommandProvider;
use Algoritma\CodingStandards\PhpCsFixer\Command\CreatePhpCsFixerConfigCommand;
use Algoritma\CodingStandards\Phpstan\Command\CreatePhpstanConfigCommand;
use Algoritma\CodingStandards\Rector\Command\CreateRectorConfigCommand;
use Algoritma\CodingStandards\StructArmed\Command\CreateStructArmedConfigCommand;
use Algoritma\CodingStandardsTest\Framework\AbstractTestCase;
use Composer\Plugin\Capability\CommandProvider as ComposerCommandProvider;

class CommandProviderTest extends AbstractTestCase
{
    public function testGetCommands(): void
    {
        $provider = new CommandProvider();

        self::assertInstanceOf(ComposerCommandProvider::class, $provider);

        $commands = $provider->getCommands();
        self::assertCount(\PHP_VERSION_ID >= 80200 ? 4 : 3, $commands);
        self::assertInstanceOf(CreatePhpCsFixerConfigCommand::class, $commands[0]);
        self::assertInstanceOf(CreatePhpstanConfigCommand::class, $commands[1]);
        self::assertInstanceOf(CreateRectorConfigCommand::class, $commands[2]);
        if (\PHP_VERSION_ID >= 80200) {
            self::assertInstanceOf(CreateStructArmedConfigCommand::class, $commands[3]);
        }
    }
}
