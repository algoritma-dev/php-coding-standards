<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Command;

use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriter;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriterInterface;
use Composer\Command\BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'algoritma-structarmed-create-config', description: 'Write the configuration for structarmed')]
class CreateStructArmedConfigCommand extends BaseCommand
{
    private StructArmedConfigWriterInterface $configWriter;

    public function __construct(?string $name = null)
    {
        $this->configWriter = new StructArmedConfigWriter();

        parent::__construct($name);
    }

    public function getConfigWriter(): StructArmedConfigWriterInterface
    {
        return $this->configWriter;
    }

    public function setConfigWriter(StructArmedConfigWriterInterface $configWriter): void
    {
        $this->configWriter = $configWriter;
    }

    protected function configure(): void
    {
        $this
            ->setName('algoritma-structarmed-create-config')
            ->setDescription('Write the configuration for structarmed')
            ->setDefinition([
                new InputOption('no-dev', null, InputOption::VALUE_NONE, 'Do not include autoload-dev directories'),
            ])
            ->setHelp(
                <<<'EOD'
                    Write config file in <comment>structarmed.php</comment>, using the preset of the detected platform.
                    An existing file is not overwritten.
                    EOD,
            )
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (is_file('structarmed.php')) {
            $output->writeln('<comment>structarmed.php already exists: left unchanged.</comment>');

            return 0;
        }

        $this->getConfigWriter()->writeConfigFile('structarmed.php', (bool) $input->getOption('no-dev'));

        $output->writeln('<success>StructArmed config file created.</success>');

        return 0;
    }
}
