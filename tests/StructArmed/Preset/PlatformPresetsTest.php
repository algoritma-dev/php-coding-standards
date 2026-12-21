<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Preset\AbstractPlatformPreset;
use Algoritma\CodingStandards\StructArmed\Preset\AkeneoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\LaravelPreset;
use Algoritma\CodingStandards\StructArmed\Preset\MagentoPreset;
use Algoritma\CodingStandards\StructArmed\Preset\OroCommercePreset;
use Algoritma\CodingStandards\StructArmed\Preset\ShopwarePreset;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Preset\Presets\SolidPreset;
use Boundwize\StructArmed\Rule\RuleInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/**
 * Same contract as SymfonyPresetTest for the other platforms; the component tables are experimental drafts.
 */
#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class PlatformPresetsTest extends TestCase
{
    /**
     * @param list<string> $keys
     */
    #[DataProvider('presetProvider')]
    public function testApplyRegistersSharedPresetsAndExactlyTheComponentKeys(AbstractPlatformPreset $preset, string $platform, array $keys): void
    {
        $rules = Architecture::define()->withPreset($preset)->getRules();

        self::assertSame($platform, $preset->platformName());
        self::assertArrayHasKey(SolidPreset::CLASS_MUST_BE_FINAL, $rules);
        $registered = array_values(array_filter(
            array_keys($rules),
            static fn (string $key): bool => str_starts_with($key, $platform . '.'),
        ));
        self::assertEqualsCanonicalizing($keys, $registered);
    }

    /**
     * @param list<string> $keys
     * @param array{string, ?string, list<string>} $misplaced className, extends, attributes
     * @param array{string, ?string, list<string>} $placed
     */
    #[DataProvider('presetProvider')]
    public function testComponentIsReportedOutsideItsNamespaceOnly(AbstractPlatformPreset $preset, string $platform, array $keys, string $key, array $misplaced, array $placed): void
    {
        $rule = Architecture::define()->withPreset($preset)->getRules()[$key];
        self::assertInstanceOf(RuleInterface::class, $rule);

        $wrong = $this->node(...$misplaced);
        self::assertTrue($rule->appliesTo($wrong));
        self::assertNotNull($rule->evaluate($wrong));

        $right = $this->node(...$placed);
        self::assertTrue($rule->appliesTo($right));
        self::assertNull($rule->evaluate($right));
    }

    /**
     * @param class-string<AbstractPlatformPreset> $preset
     */
    #[DataProvider('commonParentProvider')]
    public function testCommonDirectParentsAreRecognised(string $preset, string $key, string $parent): void
    {
        $rule = Architecture::define()->withPreset(new $preset())->getRules()[$key];
        self::assertInstanceOf(RuleInterface::class, $rule);

        self::assertTrue($rule->appliesTo($this->node('Acme\Misplaced\Thing', $parent, [])), $parent);
    }

    /**
     * @return \Generator<string, array{class-string, string, string}>
     */
    public static function commonParentProvider(): \Generator
    {
        yield 'magento action' => [MagentoPreset::class, MagentoPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE, 'Magento\Framework\App\Action\Action'];
        yield 'magento backend action' => [MagentoPreset::class, MagentoPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE, 'Magento\Backend\App\Action'];
        yield 'magento http get action' => [MagentoPreset::class, MagentoPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE, 'Magento\Framework\App\Action\HttpGetActionInterface'];
        yield 'magento template block' => [MagentoPreset::class, MagentoPreset::BLOCK_MUST_RESIDE_IN_NAMESPACE, 'Magento\Framework\View\Element\Template'];
        yield 'magento extensible model' => [MagentoPreset::class, MagentoPreset::MODEL_MUST_RESIDE_IN_NAMESPACE, 'Magento\Framework\Model\AbstractExtensibleModel'];
        yield 'laravel base controller' => [LaravelPreset::class, LaravelPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE, 'App\Http\Controllers\Controller'];
        yield 'laravel auth user' => [LaravelPreset::class, LaravelPreset::MODEL_MUST_RESIDE_IN_NAMESPACE, 'Illuminate\Foundation\Auth\User'];
    }

    public function testMagentoScansAppCode(): void
    {
        $layers = Architecture::define()->withPreset(new MagentoPreset())->getLayers();
        $paths = array_merge(...array_map(static fn (string|array $path): array => (array) $path, array_values($layers)));

        self::assertContains('app/code/', $paths);
    }

    /**
     * @return \Generator<string, array{AbstractPlatformPreset, string, list<string>, string, array{string, ?string, list<string>}, array{string, ?string, list<string>}}>
     */
    public static function presetProvider(): \Generator
    {
        yield 'laravel' => [
            new LaravelPreset(),
            'laravel',
            [
                LaravelPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
                LaravelPreset::MODEL_MUST_RESIDE_IN_NAMESPACE,
                LaravelPreset::LISTENER_MUST_RESIDE_IN_NAMESPACE,
                LaravelPreset::POLICY_MUST_RESIDE_IN_NAMESPACE,
                LaravelPreset::FORM_REQUEST_MUST_RESIDE_IN_NAMESPACE,
                LaravelPreset::MIDDLEWARE_MUST_RESIDE_IN_NAMESPACE,
            ],
            LaravelPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
            ['App\Misplaced\Home', 'Illuminate\Routing\Controller', []],
            ['App\Http\Controllers\Home', 'Illuminate\Routing\Controller', []],
        ];
        yield 'oro' => [
            new OroCommercePreset(),
            'oro',
            [
                OroCommercePreset::BUNDLE_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::DI_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::COMPILER_PASS_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::ENTITY_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::REPOSITORY_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::EVENT_LISTENER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::EVENT_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::FORM_TYPE_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::FORM_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::DATA_TRANSFORMER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::FORM_HANDLER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::CONSTRAINT_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::COMMAND_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::INSTALLER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::MIGRATION_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::FIXTURE_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::TOPIC_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::MESSAGE_PROCESSOR_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::ACL_VOTER_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::API_PROCESSOR_MUST_RESIDE_IN_NAMESPACE,
                OroCommercePreset::TWIG_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
            ],
            OroCommercePreset::ENTITY_MUST_RESIDE_IN_NAMESPACE,
            ['Acme\Bundle\ShopBundle\Model\Product', null, ['Doctrine\ORM\Mapping\Entity']],
            ['Acme\Bundle\ShopBundle\Entity\Product', null, ['Doctrine\ORM\Mapping\Entity']],
        ];
        yield 'akeneo' => [
            new AkeneoPreset(),
            'akeneo',
            [
                AkeneoPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::REPOSITORY_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::COMMAND_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::READER_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::PROCESSOR_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::WRITER_MUST_RESIDE_IN_NAMESPACE,
                AkeneoPreset::EVENT_SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE,
            ],
            AkeneoPreset::READER_MUST_RESIDE_IN_NAMESPACE,
            ['Acme\Connector\Misplaced\ProductReader', 'Akeneo\Tool\Component\Batch\Item\ItemReaderInterface', []],
            ['Acme\Connector\Reader\ProductReader', 'Akeneo\Tool\Component\Batch\Item\ItemReaderInterface', []],
        ];
        yield 'magento' => [
            new MagentoPreset(),
            'magento',
            [
                MagentoPreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::BLOCK_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::OBSERVER_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::PLUGIN_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::SETUP_PATCH_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::MODEL_MUST_RESIDE_IN_NAMESPACE,
                MagentoPreset::CONSOLE_COMMAND_MUST_RESIDE_IN_NAMESPACE,
            ],
            MagentoPreset::OBSERVER_MUST_RESIDE_IN_NAMESPACE,
            ['Acme\Shop\Model\Watcher', 'Magento\Framework\Event\ObserverInterface', []],
            ['Acme\Shop\Observer\Watcher', 'Magento\Framework\Event\ObserverInterface', []],
        ];
        yield 'shopware' => [
            new ShopwarePreset(),
            'shopware',
            [
                ShopwarePreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
                ShopwarePreset::ENTITY_DEFINITION_MUST_RESIDE_IN_NAMESPACE,
                ShopwarePreset::SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE,
                ShopwarePreset::SCHEDULED_TASK_MUST_RESIDE_IN_NAMESPACE,
                ShopwarePreset::MIGRATION_MUST_RESIDE_IN_NAMESPACE,
                ShopwarePreset::COMMAND_MUST_RESIDE_IN_NAMESPACE,
            ],
            ShopwarePreset::MIGRATION_MUST_RESIDE_IN_NAMESPACE,
            ['Acme\Plugin\Misplaced\Migration1', 'Shopware\Core\Framework\Migration\MigrationStep', []],
            ['Acme\Plugin\Migration\Migration1', 'Shopware\Core\Framework\Migration\MigrationStep', []],
        ];
    }

    /**
     * @param list<string> $attributes
     */
    private function node(string $className, ?string $extends, array $attributes): ClassNode
    {
        return new ClassNode(
            className: $className,
            file: '/tmp/x.php',
            line: 1,
            layer: null,
            extends: $extends,
            isAbstract: false,
            isFinal: false,
            isInterface: false,
            isReadonly: false,
            attributes: $attributes,
        );
    }
}
