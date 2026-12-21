<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\Composer;

use Algoritma\CodingStandards\PhpCsFixer\Writer\PhpCsConfigFixerWriter;
use Algoritma\CodingStandards\PhpCsFixer\Writer\PhpCsConfigWriterInterface;
use Algoritma\CodingStandards\Phpstan\Writer\PhpstanAlgoritmaConfigWriter;
use Algoritma\CodingStandards\Phpstan\Writer\PhpstanConfigWriter;
use Algoritma\CodingStandards\Phpstan\Writer\PhpstanConfigWriterInterface;
use Algoritma\CodingStandards\Rector\Writer\RectorConfigWriter;
use Algoritma\CodingStandards\Rector\Writer\RectorConfigWriterInterface;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriter;
use Algoritma\CodingStandards\StructArmed\Writer\StructArmedConfigWriterInterface;
use Composer\Factory;
use Composer\InstalledVersions;
use Composer\IO\IOInterface;
use Composer\Json\JsonFile;
use Composer\Package\PackageInterface;
use Composer\Semver\Semver;
use Symfony\Component\Filesystem\Filesystem;

class Installer
{
    private readonly string $projectRoot;

    /**
     * @var array<string, mixed>
     */
    private array $composerDefinition;

    private JsonFile $composerJson;

    /**
     * @var callable(): bool
     */
    private $structArmedAvailable;

    /**
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    public function __construct(
        private readonly IOInterface $io,
        ?string $projectRoot = null,
        ?string $composerPath = null,
        private readonly PhpCsConfigWriterInterface $phpCsWriter = new PhpCsConfigFixerWriter(),
        private readonly PhpstanConfigWriterInterface $phpstanWriter = new PhpstanConfigWriter(),
        private readonly PhpstanConfigWriterInterface $phpstanAlgoritmaWriter = new PhpstanAlgoritmaConfigWriter(),
        private readonly RectorConfigWriterInterface $rectorWriter = new RectorConfigWriter(),
        private readonly StructArmedConfigWriterInterface $structArmedWriter = new StructArmedConfigWriter(),
        ?callable $structArmedAvailable = null
    ) {
        $this->structArmedAvailable = $structArmedAvailable ?? static fn (): bool => \PHP_VERSION_ID >= 80200
            && class_exists(InstalledVersions::class)
            && InstalledVersions::isInstalled('boundwize/structarmed');

        $composerFile = $composerPath ?? Factory::getComposerFile();
        $projectRootPath = $projectRoot ?: realpath(\dirname($composerFile));

        if (! $projectRootPath) {
            throw new \RuntimeException('Unable to get project root.');
        }

        $this->projectRoot = rtrim($projectRootPath, '/\\');

        // Parse the composer.json
        $this->parseComposerDefinition($composerFile);
    }

    /**
     * @throws \Exception
     */
    public function installCommands(): void
    {
        $this->io->write('<info>Setting up Algoritma Coding Standards</info>');
        $this->createPhpCsConfig();
        $this->createPhpstanConfig();
        $this->createPhpstanAlgoritmaConfig();
        $this->createRectorConfig();
        $this->createStructArmedConfig();
        $this->suggestPhpstanExtensions();
        $this->requestAddComposerScripts();
        $this->composerJson->write($this->composerDefinition);
    }

    /**
     * Check if we need to do some upgrades.
     */
    public function checkUpgrade(PackageInterface $currentPackage, PackageInterface $targetPackage): void
    {
        if (! $this->io->isInteractive()) {
            $this->io->write("\n  <info>Skipping configuration upgrade due to --no-interactive flag.</info>");

            return;
        }

        if ($this->isBcBreak($currentPackage, $targetPackage)) {
            $question = [
                '  <error>You are upgrading "' . $currentPackage->getPrettyName() . '" with possible BC breaks.</error>',
                sprintf(
                    '  <question>%s</question>',
                    'Do you want to write the new configuration? (Y/n)',
                ),
            ];

            $answer = $this->io->askConfirmation(implode("\n", $question), true);

            if ($answer) {
                $this->io->write("\n  <info>Writing configuration in project root (old configuration will renamed *.old)...</info>");

                $fs = new Filesystem();

                if ($fs->exists($this->projectRoot . '/.php-cs-fixer.dist.php')) {
                    $fs->rename($this->projectRoot . '/.php-cs-fixer.dist.php', $this->projectRoot . '/.php-cs-fixer.php.old');
                }

                if ($fs->exists($this->projectRoot . '/phpstan.neon')) {
                    $fs->rename($this->projectRoot . '/phpstan.neon', $this->projectRoot . '/phpstan.neon.old');
                }

                if ($fs->exists($this->projectRoot . '/rector.php')) {
                    $fs->rename($this->projectRoot . '/rector.php', $this->projectRoot . '/rector.php.old');
                }

                $this->phpCsWriter->writeConfigFile($this->projectRoot . '/.php-cs-fixer.dist.php');
                $this->phpstanWriter->writeConfigFile($this->projectRoot . '/phpstan.neon');
                $this->rectorWriter->writeConfigFile($this->projectRoot . '/rector.php');
            }
        }

        $this->phpstanAlgoritmaWriter->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php');

        if ($this->isStructArmedAvailable()) {
            $this->createStructArmedConfig();
        }

        $this->requestAddComposerScripts();
        $this->composerJson->write($this->composerDefinition);
    }

    public function createPhpCsConfig(): void
    {
        $destPath = $this->projectRoot . '/.php-cs-fixer.dist.php';

        if (is_file($destPath)) {
            $this->io->write("\n  <comment>Skipping... CS config file already exists.</comment>");
            $this->io->write('  <info>Delete .php-cs-fixer.dist.php if you want to install it.</info>');

            return;
        }

        $this->phpCsWriter->writeConfigFile($this->projectRoot . '/.php-cs-fixer.dist.php', false, true);
    }

    public function createPhpstanConfig(): void
    {
        $destPath = $this->projectRoot . '/phpstan.neon';

        if (is_file($destPath)) {
            $this->io->write("\n  <comment>Skipping... PHPStan config file already exists.</comment>");
            $this->io->write('  <info>Delete phpstan.neon if you want to install it.</info>');

            return;
        }

        $this->phpstanWriter->writeConfigFile($this->projectRoot . '/phpstan.neon');
    }

    public function createPhpstanAlgoritmaConfig(): void
    {
        $this->phpstanAlgoritmaWriter->writeConfigFile($this->projectRoot . '/phpstan-algoritma-config.php');
    }

    public function createRectorConfig(): void
    {
        $destPath = $this->projectRoot . '/rector.php';

        if (is_file($destPath)) {
            $this->io->write("\n  <comment>Skipping... Rector config file already exists.</comment>");
            $this->io->write('  <info>Delete rector.php if you want to install it.</info>');

            return;
        }

        $this->rectorWriter->writeConfigFile($this->projectRoot . '/rector.php');
    }

    public function createStructArmedConfig(): void
    {
        if (! $this->isStructArmedAvailable()) {
            $this->io->write("\n  <comment>Skipping... StructArmed is not installed (it needs PHP >= 8.2).</comment>\n  <info>Install it with: composer require --dev boundwize/structarmed</info>");

            return;
        }

        $destPath = $this->projectRoot . '/structarmed.php';

        if (is_file($destPath) || is_file($this->projectRoot . '/structarmed.dist.php')) {
            $this->io->write("\n  <comment>Skipping... StructArmed config file already exists.</comment>");
            $this->io->write('  <info>Delete structarmed.php if you want to install it.</info>');

            return;
        }

        $this->structArmedWriter->writeConfigFile($destPath);
    }

    /**
     * Suggest PHPStan extensions to install based on detected packages.
     *
     * Each entry maps a detected package to the recommended PHPStan extension.
     * Extensions are not installed automatically — Composer cannot safely
     * re-resolve dependencies inside an install event — so the user is asked
     * to run the require command. The extension-installer plugin then registers
     * the extension in phpstan.neon automatically once it lands in vendor.
     */
    public function suggestPhpstanExtensions(): void
    {
        if (! class_exists(InstalledVersions::class)) {
            return;
        }

        $extensions = [
            'symfony/framework-bundle' => 'phpstan/phpstan-symfony',
            'doctrine/orm' => 'phpstan/phpstan-doctrine',
            'phpunit/phpunit' => 'phpstan/phpstan-phpunit',
        ];

        $missing = [];
        foreach ($extensions as $package => $extension) {
            if (InstalledVersions::isInstalled($package) && ! InstalledVersions::isInstalled($extension)) {
                $missing[] = $extension;
            }
        }

        if ($missing === []) {
            return;
        }

        $this->io->write("\n<info>Detected packages that have matching PHPStan extensions.</info>");
        $this->io->write('<info>Install them with:</info>');
        $this->io->write(sprintf('  <comment>composer require --dev %s</comment>', implode(' ', $missing)));
    }

    public function requestAddComposerScripts(): void
    {
        $scripts = [
            'cs-check' => 'php-cs-fixer fix --dry-run --diff',
            'cs-fix' => 'php-cs-fixer fix --diff',
            'rector-check' => 'rector process --dry-run',
            'rector-fix' => 'rector process',
            'phpstan' => 'phpstan analyze --memory-limit=-1',
        ];

        if ($this->isStructArmedAvailable()) {
            $scripts['structarmed'] = 'structarmed analyse';
        }

        if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled('oro/commerce')) {
            if (! InstalledVersions::isInstalled('oro/upgrade-toolkit')) {
                $this->io->write("\n<info>Please install 'oro/upgrade-toolkit' with composer require oro/upgrade-toolkit:dev-master --dev</info>");
            }

            $scripts['upgrade-toolkit-check'] = 'upgrade-toolkit --dry-run';
            $scripts['upgrade-toolkit-fix'] = 'upgrade-toolkit';
        }

        $scriptsDefinition = $this->composerDefinition['scripts'] ?? [];
        $diffScripts = array_diff_key($scripts, $scriptsDefinition);

        if (\is_array($scriptsDefinition) && $diffScripts === []) {
            $this->io->write("\n  <comment>Skipping... Scripts already exist in composer.json.</comment>");

            return;
        }

        $list = [];
        foreach ($diffScripts as $key => $command) {
            $list[] = '  - <info>' . $key . ': ' . $command . '</info>';
        }

        $question = [
            sprintf(
                "  <question>%s</question>\n",
                'Do you want to add scripts to composer.json? (Y/n)',
            ),
            implode("\n", $list),
            'Answer: ',
        ];

        $answer = $this->io->askConfirmation(implode("\n", $question), true);

        if (! $answer) {
            return;
        }

        if (! \array_key_exists('scripts', $this->composerDefinition)) {
            $this->composerDefinition['scripts'] = [];
        }

        foreach ($scripts as $key => $command) {
            if (isset($this->composerDefinition['scripts'][$key]) && $this->composerDefinition['scripts'][$key] !== $command) {
                $this->io->write([
                    sprintf('  <error>Another script "%s" exists!</error>', $key),
                    '  If you want, you can replace it manually with:',
                    sprintf("\n  <comment>\"%s\": \"%s\"</comment>", $key, $command),
                ]);
                continue;
            }

            $this->addComposerScript($key, $command);
        }
    }

    protected function addComposerScript(string $composerCommand, string $command): void
    {
        /** @var array<string, mixed> $scripts */
        $scripts = $this->composerDefinition['scripts'] ?? [];

        $scripts[$composerCommand] = $command;

        $this->composerDefinition['scripts'] = $scripts;
    }

    private function isStructArmedAvailable(): bool
    {
        return ($this->structArmedAvailable)();
    }

    private function isBcBreak(PackageInterface $currentPackage, PackageInterface $targetPackage): bool
    {
        if ($targetPackage->getFullPrettyVersion() === $currentPackage->getFullPrettyVersion()) {
            return false;
        }

        $constraint = $currentPackage->getVersion();
        if (! str_starts_with($constraint, 'dev-')) {
            $constraint = '^' . $constraint;
        }

        return ! $targetPackage->getVersion() || ! Semver::satisfies($targetPackage->getVersion(), $constraint);
    }

    /**
     * @throws \RuntimeException
     * @throws \InvalidArgumentException
     */
    private function parseComposerDefinition(string $composerFile): void
    {
        $this->composerJson = new JsonFile($composerFile);
        /** @var array<string, mixed> $definition */
        $definition = $this->composerJson->read();
        $this->composerDefinition = $definition;
    }
}
