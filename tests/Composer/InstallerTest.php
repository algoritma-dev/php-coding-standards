<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\Composer;

use Algoritma\CodingStandards\Composer\Installer;
use Algoritma\CodingStandards\PhpCsFixer\Writer\PhpCsConfigWriterInterface;
use Algoritma\CodingStandards\Phpstan\Writer\PhpstanConfigWriterInterface;
use Algoritma\CodingStandards\Rector\Writer\RectorConfigWriterInterface;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriterInterface;
use Algoritma\CodingStandardsTest\Framework\AbstractTestCase;
use Algoritma\CodingStandardsTest\Util;
use Composer\IO\IOInterface;
use Composer\Package\Package;
use Composer\Package\PackageInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Prophecy\Argument;
use Symfony\Component\Filesystem\Filesystem;

class InstallerTest extends AbstractTestCase
{
    private string $composerFilePath;

    private string $projectRoot;

    protected function setUp(): void
    {
        parent::setUp();

        $this->projectRoot = sys_get_temp_dir() . '/' . uniqid('test', true);
        mkdir($this->projectRoot, 0o777, true);

        $this->composerFilePath = $this->projectRoot . '/composer.json';
        file_put_contents($this->composerFilePath, Util::getComposerContent());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $filesystem = new Filesystem();
        $filesystem->remove($this->projectRoot);
    }

    /**
     * @return array{array{string, string}, array{string, string}}[]
     */
    public static function invalidUpgradeProvider(): array
    {
        return [
            [['0.1.0.0', '0.1.0'], ['0.1.0.0', '0.1.0']],
            [['dev-master', 'dev-master'], ['dev-master', 'dev-master']],
            [['dev-master#12345', 'dev-master'], ['dev-master#12345', 'dev-master']],
            [['dev-master#12345', 'dev-master'], ['dev-master#12346', 'dev-master']],
        ];
    }

    /**
     * @return array{array{string, string}, array{string, string}}[]
     */
    public static function validUpgradeProvider(): array
    {
        return [
            [['0.1.0.0', '0.1.0'], ['0.2.0.0', '0.2.0']],
            [['0.1.0.0', '0.1.0'], ['1.0.0.0', '1.0.0']],
            [['1.0.0.0', '1.0.0'], ['2.0.0.0', '2.0.0']],
            [['dev-master', 'dev-master'], ['dev-feature', 'dev-feature']],
        ];
    }

    /**
     * @return array{array{string, string}, array{string, string}}[]
     */
    public static function validUpgradeMinorsProvider(): array
    {
        return [
            [['0.1.0.1', '0.1.1'], ['0.1.0.2', '0.1.2']],
        ];
    }

    /**
     * @param array{string, string} $currentPackageV
     * @param array{string, string} $targetPackageV
     */
    #[DataProvider('invalidUpgradeProvider')]
    public function testCheckUpgradeTestNotNecessary(array $currentPackageV, array $targetPackageV): void
    {
        $currentPackage = new Package('dummy', $currentPackageV[0], $currentPackageV[1]);
        $targetPackage = new Package('dummy', $targetPackageV[0], $targetPackageV[1]);

        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);
        $phpstanWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $phpstanAlgoritmaWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $rectorWriter = $this->prophesize(RectorConfigWriterInterface::class);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
            $phpstanWriter->reveal(),
            $phpstanAlgoritmaWriter->reveal(),
            $rectorWriter->reveal(),
        );

        $io->isInteractive()
            ->willReturn(true);
        $io->askConfirmation(Argument::cetera())
            ->willReturn(true)
            ->shouldBeCalled();

        $phpCsWriter->writeConfigFile($this->projectRoot . '/.php-cs-fixer.dist.php')->shouldNotBeCalled();
        $phpstanWriter->writeConfigFile($this->projectRoot . '/phpstan.neon')->shouldNotBeCalled();
        $rectorWriter->writeConfigFile($this->projectRoot . '/rector.php')->shouldNotBeCalled();
        $phpstanAlgoritmaWriter->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php')->shouldBeCalled();

        $installer->checkUpgrade($currentPackage, $targetPackage);
    }

    /**
     * @param array{string, string} $currentPackageV
     * @param array{string, string} $targetPackageV
     */
    #[DataProvider('validUpgradeProvider')]
    public function testCheckUpgradeTestNecessary(array $currentPackageV, array $targetPackageV): void
    {
        $currentPackage = new Package('dummy', $currentPackageV[0], $currentPackageV[1]);
        $targetPackage = new Package('dummy', $targetPackageV[0], $targetPackageV[1]);

        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);
        $phpstanWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $phpstanAlgoritmaWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $rectorWriter = $this->prophesize(RectorConfigWriterInterface::class);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
            $phpstanWriter->reveal(),
            $phpstanAlgoritmaWriter->reveal(),
            $rectorWriter->reveal(),
        );

        $io->isInteractive()
            ->willReturn(true);
        $io->write(Argument::cetera())
            ->shouldBeCalled();
        $io->askConfirmation(Argument::cetera())
            ->willReturn(true)
            ->shouldBeCalled();

        $installer->checkUpgrade($currentPackage, $targetPackage);
    }

    /**
     * @param array{string, string} $currentPackageV
     * @param array{string, string} $targetPackageV
     */
    #[DataProvider('validUpgradeMinorsProvider')]
    public function testCheckUpgradeTestNecessaryMinor(array $currentPackageV, array $targetPackageV): void
    {
        $currentPackage = new Package('dummy', $currentPackageV[0], $currentPackageV[1]);
        $targetPackage = new Package('dummy', $targetPackageV[0], $targetPackageV[1]);

        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);
        $phpstanWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $phpstanAlgoritmaWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $rectorWriter = $this->prophesize(RectorConfigWriterInterface::class);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
            $phpstanWriter->reveal(),
            $phpstanAlgoritmaWriter->reveal(),
            $rectorWriter->reveal(),
        );

        $io->isInteractive()
            ->willReturn(true);
        $io->write(Argument::cetera())
            ->shouldNotBeCalled();
        $io->askConfirmation(Argument::cetera())
            ->shouldBeCalled();

        $phpstanAlgoritmaWriter->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php')->shouldBeCalled();

        $installer->checkUpgrade($currentPackage, $targetPackage);
    }

    public function testCheckUpgrade(): void
    {
        $currentPackage = new Package('dummy', '0.1.0', '0.1.0');
        $targetPackage = new Package('dummy', '0.2.0', '0.2.0');

        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);
        $phpstanWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $phpstanAlgoritmaWriter = $this->prophesize(PhpstanConfigWriterInterface::class);
        $rectorWriter = $this->prophesize(RectorConfigWriterInterface::class);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
            $phpstanWriter->reveal(),
            $phpstanAlgoritmaWriter->reveal(),
            $rectorWriter->reveal(),
        );

        $io->isInteractive()
            ->willReturn(true);
        $io->write(Argument::cetera())->shouldBeCalled();
        $io->askConfirmation(Argument::cetera())
            ->willReturn(true)
            ->shouldBeCalled();

        $phpCsWriter->writeConfigFile($this->projectRoot . '/.php-cs-fixer.dist.php')->shouldBeCalled();
        $phpstanWriter->writeConfigFile($this->projectRoot . '/phpstan.neon')->shouldBeCalled();
        $rectorWriter->writeConfigFile($this->projectRoot . '/rector.php')->shouldBeCalled();
        $phpstanAlgoritmaWriter->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php')->shouldBeCalled();

        $phpstanAlgoritmaWriter
            ->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php')
            ->shouldBeCalled();

        $installer->checkUpgrade($currentPackage, $targetPackage);
    }

    public function testCheckUpgradeShouldntWriteWithNoInteractiveInput(): void
    {
        $currentPackage = new Package('dummy', '0.1.0', '0.1.0');
        $targetPackage = new Package('dummy', '0.2.0', '0.2.0');

        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
        );

        $io->isInteractive()
            ->willReturn(false);

        $io->write(Argument::containingString('Skip'))->shouldBeCalled();
        $phpCsWriter->writeConfigFile(Argument::cetera())
            ->shouldNotBeCalled();

        $installer->checkUpgrade($currentPackage, $targetPackage);
    }

    public function testCreatePhpCsFixerConfigWithAlreadyExistingFile(): void
    {
        touch($this->projectRoot . '/.php-cs-fixer.dist.php');

        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);

        $phpCsWriter->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
        $io->write(Argument::any())->shouldBeCalled();
        $io->askConfirmation(Argument::cetera())->shouldNotBeCalled();
        $package->getAutoload()->willReturn([]);
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
        );
        $installer->createPhpCsConfig();
    }

    public function testCreatePhpstanConfigWithAlreadyExistingFile(): void
    {
        touch($this->projectRoot . '/phpstan.neon');

        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(PhpstanConfigWriterInterface::class);

        $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
        $io->write(Argument::any())->shouldBeCalled();
        $io->askConfirmation(Argument::cetera())->shouldNotBeCalled();
        $package->getAutoload()->willReturn([]);
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            phpstanWriter: $writer->reveal(),
        );
        $installer->createPhpstanConfig();
    }

    public function testCreatePhpstanAlgoritmaConfigWithAlreadyExistingFileShouldWriteAnyway(): void
    {
        touch($this->projectRoot . '/phpstan-algoritma-config.neon');

        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(PhpstanConfigWriterInterface::class);

        $writer->writeConfigFile(Argument::cetera())->shouldBeCalled();
        $package->getAutoload()->willReturn([]);
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            phpstanAlgoritmaWriter: $writer->reveal(),
        );
        $installer->createPhpstanAlgoritmaConfig();
    }

    public function testCreateRectorConfigWithAlreadyExistingFile(): void
    {
        touch($this->projectRoot . '/rector.php');

        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(RectorConfigWriterInterface::class);

        $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
        $io->write(Argument::any())->shouldBeCalled();
        $io->askConfirmation(Argument::cetera())->shouldNotBeCalled();
        $package->getAutoload()->willReturn([]);
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            rectorWriter: $writer->reveal(),
        );
        $installer->createRectorConfig();
    }

    public function testCheckUpgradeCreatesMissingStructArmedConfig(): void
    {
        $io = $this->prophesize(IOInterface::class);
        $io->isInteractive()->willReturn(true);
        $io->write(Argument::cetera())->willReturn(null);
        $io->askConfirmation(Argument::cetera())->willReturn(false);

        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $writer->writeConfigFile($this->projectRoot . '/structarmed.php')->shouldBeCalledOnce();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            structArmedWriter: $writer->reveal(),
            structArmedAvailable: static fn (): bool => true,
        );
        $installer->checkUpgrade(new Package('dummy', '0.1.0', '0.1.0'), new Package('dummy', '0.1.1', '0.1.1'));
    }

    public function testCreateStructArmedConfigWithExistingDistFile(): void
    {
        touch($this->projectRoot . '/structarmed.dist.php');

        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            structArmedWriter: $writer->reveal(),
            structArmedAvailable: static fn (): bool => true,
        );
        $installer->createStructArmedConfig();
    }

    public function testCreateStructArmedConfigWhenAvailable(): void
    {
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $writer->writeConfigFile($this->projectRoot . '/structarmed.php')->shouldBeCalled();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            structArmedWriter: $writer->reveal(),
            structArmedAvailable: static fn (): bool => true,
        );
        $installer->createStructArmedConfig();
    }

    public function testCreateStructArmedConfigIsSkippedWhenNotAvailable(): void
    {
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
        $io->write(Argument::containingString('composer require --dev boundwize/structarmed'))->shouldBeCalled();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            structArmedWriter: $writer->reveal(),
            structArmedAvailable: static fn (): bool => false,
        );
        $installer->createStructArmedConfig();
    }

    public function testCreateStructArmedConfigWithAlreadyExistingFile(): void
    {
        touch($this->projectRoot . '/structarmed.php');

        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(StructArmedConfigWriterInterface::class);
        $writer->writeConfigFile(Argument::cetera())->shouldNotBeCalled();
        $io->write(Argument::any())->shouldBeCalled();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            structArmedWriter: $writer->reveal(),
            structArmedAvailable: static fn (): bool => true,
        );
        $installer->createStructArmedConfig();
    }

    public function testStructArmedScriptIsAddedOnlyWhenAvailable(): void
    {
        foreach ([true, false] as $available) {
            file_put_contents($this->composerFilePath, Util::getComposerContent());
            $io = $this->prophesize(IOInterface::class);
            $io->write(Argument::cetera())->willReturn(null);
            $io->askConfirmation(Argument::cetera())->willReturn(true);

            $installer = new Installer(
                $io->reveal(),
                $this->projectRoot,
                $this->composerFilePath,
                $this->prophesize(PhpCsConfigWriterInterface::class)->reveal(),
                $this->prophesize(PhpstanConfigWriterInterface::class)->reveal(),
                $this->prophesize(PhpstanConfigWriterInterface::class)->reveal(),
                $this->prophesize(RectorConfigWriterInterface::class)->reveal(),
                $this->prophesize(StructArmedConfigWriterInterface::class)->reveal(),
                static fn (): bool => $available,
            );
            $installer->installCommands();

            /** @var array{scripts?: array<string, string>} $composer */
            $composer = json_decode((string) file_get_contents($this->composerFilePath), true);
            self::assertSame($available, isset($composer['scripts']['structarmed']));
        }
    }

    public function testRequestCreatePhpCsFixerConfig(): void
    {
        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $phpCsWriter = $this->prophesize(PhpCsConfigWriterInterface::class);

        $package->getAutoload()->willReturn([]);
        $package->getDevAutoload()->willReturn([]);
        $phpCsWriter->writeConfigFile($this->projectRoot . '/.php-cs-fixer.dist.php', false, true)
            ->shouldBeCalled();

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            $phpCsWriter->reveal(),
        );

        $installer->createPhpCsConfig();
    }

    public function testRequestCreatePhpstanConfig(): void
    {
        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(PhpstanConfigWriterInterface::class);

        $package->getAutoload()->willReturn([]);
        $writer->writeConfigFile($this->projectRoot . '/phpstan.neon')
            ->shouldBeCalled();
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            phpstanWriter: $writer->reveal(),
        );

        $installer->createPhpstanConfig();
    }

    public function testCreatePhpstanAlgoritmaConfig(): void
    {
        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(PhpstanConfigWriterInterface::class);

        $package->getAutoload()->willReturn([]);
        $writer->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php')->shouldBeCalled();
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            phpstanAlgoritmaWriter: $writer->reveal(),
        );

        $installer->createPhpstanAlgoritmaConfig();
    }

    public function testRequestCreateRectorConfig(): void
    {
        $package = $this->prophesize(PackageInterface::class);
        $io = $this->prophesize(IOInterface::class);
        $writer = $this->prophesize(RectorConfigWriterInterface::class);

        $package->getAutoload()->willReturn([]);
        $writer->writeConfigFile($this->projectRoot . '/rector.php')
            ->shouldBeCalled();
        $package->getDevAutoload()->willReturn([]);

        $installer = new Installer(
            $io->reveal(),
            $this->projectRoot,
            $this->composerFilePath,
            rectorWriter: $writer->reveal(),
        );

        $installer->createRectorConfig();
    }
}
