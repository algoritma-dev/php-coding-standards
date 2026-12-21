<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\Composer;

use Algoritma\CodingStandards\PhpCsFixer\Command\CreatePhpCsFixerConfigCommand;
use Algoritma\CodingStandards\Phpstan\Command\CreatePhpstanConfigCommand;
use Algoritma\CodingStandards\Rector\Command\CreateRectorConfigCommand;
use Algoritma\CodingStandards\StructArmed\Command\CreateStructArmedConfigCommand;
use Composer\Plugin\Capability\CommandProvider as ComposerCommandProvider;

class CommandProvider implements ComposerCommandProvider
{
    /**
     * Retrieves an array of commands.
     *
     * The StructArmed command needs PHP 8.2 (boundwize/structarmed requirement).
     *
     * @return list<CreatePhpCsFixerConfigCommand|CreatePhpstanConfigCommand|CreateRectorConfigCommand|CreateStructArmedConfigCommand>
     */
    public function getCommands(): array
    {
        $commands = [
            new CreatePhpCsFixerConfigCommand(),
            new CreatePhpstanConfigCommand(),
            new CreateRectorConfigCommand(),
        ];

        if (\PHP_VERSION_ID >= 80200) {
            $commands[] = new CreateStructArmedConfigCommand();
        }

        return $commands;
    }
}
