<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Command;

use Algoritma\CodingStandards\StructArmed\Command\CreateStructArmedConfigCommand;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriterInterface;
use Algoritma\CodingStandardsTest\Framework\AbstractTestCase;
use Boundwize\StructArmed\Preset\PresetInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use Prophecy\Argument;
use Symfony\Component\Console\Input\ArgvInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Output\OutputInterface;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class CreateStructArmedConfigCommandTest extends AbstractTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        putenv('COMPOSER_HOME=' . sys_get_temp_dir());
    }

    public function testSetConfigWriter(): void
    {
        $command = new CreateStructArmedConfigCommand();
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $command->setConfigWriter($writer->reveal());

        self::assertSame($writer->reveal(), $command->getConfigWriter());
    }

    /**
     * @param list<string> $args
     */
    #[DataProvider('executeProvider')]
    public function testExecute(array $args, bool $noDev): void
    {
        $command = new CreateStructArmedConfigCommand();
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $command->setConfigWriter($writer->reveal());

        $input = new ArgvInput($args, $command->getDefinition());
        $output = $this->prophesize(OutputInterface::class);

        $writer->writeConfigFile('structarmed.php', $noDev)->shouldBeCalled();

        self::assertSame('algoritma-structarmed-create-config', $command->getName());
        self::assertSame(0, $command->run($input, $output->reveal()));
    }

    public function testExistingConfigIsReportedAsKept(): void
    {
        $dir = sys_get_temp_dir() . '/structarmed-cmd-' . uniqid();
        mkdir($dir);
        touch($dir . '/structarmed.php');
        $previous = getcwd();
        chdir($dir);

        try {
            $command = new CreateStructArmedConfigCommand();
            $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
            $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
            $command->setConfigWriter($writer->reveal());

            $output = new BufferedOutput();
            self::assertSame(0, $command->run(new ArgvInput(['algoritma-structarmed-create-config'], $command->getDefinition()), $output));
            self::assertStringContainsString('already exists', $output->fetch());
        } finally {
            chdir((string) $previous);
            unlink($dir . '/structarmed.php');
            rmdir($dir);
        }
    }

    /**
     * @return array{list<string>, bool}[]
     */
    public static function executeProvider(): array
    {
        return [
            [['algoritma-structarmed-create-config'], false],
            [['algoritma-structarmed-create-config', '--no-dev'], true],
        ];
    }
}
