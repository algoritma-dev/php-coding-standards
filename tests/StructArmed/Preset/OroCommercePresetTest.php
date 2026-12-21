<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Preset\OroCommercePreset;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Architecture;
use Boundwize\StructArmed\Preset\PresetInterface;
use Boundwize\StructArmed\Rule\RuleInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

/**
 * Component table derived from the layout of the Oro Bundle namespaces (platform, orocommerce, customer-portal);
 * every row has a misplaced class (reported) and properly placed ones (accepted).
 */
#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class OroCommercePresetTest extends TestCase
{
    private const BUNDLE = 'Acme\Bundle\ShopBundle\\';

    /**
     * @param array{0: string, 1?: string|null, 2?: list<string>, 3?: list<string>} $misplaced class, extends, implements, attributes
     * @param list<array{0: string, 1?: string|null, 2?: list<string>, 3?: list<string>}> $placed
     */
    #[DataProvider('componentProvider')]
    public function testComponentIsReportedOutsideItsNamespaceOnly(string $key, array $misplaced, array $placed): void
    {
        $rule = Architecture::define()->withPreset(new OroCommercePreset())->getRules()[$key];
        self::assertInstanceOf(RuleInterface::class, $rule);

        $wrong = $this->node(...$misplaced);
        self::assertTrue($rule->appliesTo($wrong), 'applies to ' . $misplaced[0]);
        self::assertNotNull($rule->evaluate($wrong), 'reports ' . $misplaced[0]);

        foreach ($placed as $spec) {
            $right = $this->node(...$spec);
            self::assertTrue($rule->appliesTo($right), 'applies to ' . $spec[0]);
            self::assertNull($rule->evaluate($right), 'accepts ' . $spec[0]);
        }
    }

    /**
     * @param array{0: string, 1?: string|null, 2?: list<string>, 3?: list<string>} $misplaced
     */
    #[DataProvider('componentProvider')]
    public function testClassesOutsideBundlesAreNeverReported(string $key, array $misplaced): void
    {
        $rule = Architecture::define()->withPreset(new OroCommercePreset())->getRules()[$key];
        self::assertInstanceOf(RuleInterface::class, $rule);

        $outside = $this->node('App\Whatever\Thing' . substr($misplaced[0], (int) strrpos($misplaced[0], '\\') + 1), ...\array_slice($misplaced, 1));

        self::assertNull($rule->evaluate($outside));
    }

    /**
     * @return \Generator<string, array{string, array{0: string, 1?: string|null, 2?: list<string>, 3?: list<string>}, list<array{0: string, 1?: string|null, 2?: list<string>, 3?: list<string>}>}>
     */
    public static function componentProvider(): \Generator
    {
        $b = self::BUNDLE;

        yield 'bundle class' => [OroCommercePreset::BUNDLE_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\AcmeShopBundle', 'Symfony\Component\HttpKernel\Bundle\Bundle'],
            [[$b . 'AcmeShopBundle', 'Symfony\Component\HttpKernel\Bundle\Bundle']]];
        yield 'dependency injection extension' => [OroCommercePreset::DI_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\AcmeShopExtension', 'Symfony\Component\HttpKernel\DependencyInjection\Extension'],
            [[$b . 'DependencyInjection\AcmeShopExtension', 'Symfony\Component\HttpKernel\DependencyInjection\Extension']]];
        yield 'compiler pass' => [OroCommercePreset::COMPILER_PASS_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\RegisterPass', null, ['Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface']],
            [
                [$b . 'DependencyInjection\Compiler\RegisterPass', null, ['Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface']],
                [$b . 'DependencyInjection\CompilerPass\RegisterPass', null, ['Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface']],
            ]];
        yield 'controller' => [OroCommercePreset::CONTROLLER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\HomeController', 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController'],
            [
                [$b . 'Controller\HomeController', 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController'],
                [$b . 'Controller\Frontend\HomeController', 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController'],
                [$b . 'Controller\Api\Rest\HomeController', 'Symfony\Bundle\FrameworkBundle\Controller\AbstractController'],
            ]];
        yield 'entity' => [OroCommercePreset::ENTITY_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Model\Product', null, [], ['Doctrine\ORM\Mapping\Entity']],
            [[$b . 'Entity\Product', null, [], ['Doctrine\ORM\Mapping\Entity']]]];
        yield 'repository' => [OroCommercePreset::REPOSITORY_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ProductRepository', 'Doctrine\ORM\EntityRepository'],
            [[$b . 'Entity\Repository\ProductRepository', 'Doctrine\ORM\EntityRepository']]];
        yield 'event listener' => [OroCommercePreset::EVENT_LISTENER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ProductListener'],
            [
                [$b . 'EventListener\ProductListener'],
                [$b . 'EventListener\ORM\ProductListener'],
                [$b . 'Entity\EntityListener\ProductListener'],
                [$b . 'Datagrid\EventListener\ProductListener'],
                [$b . 'DataGrid\EventListener\ProductListener'],
                [$b . 'Datagrid\DraftSession\ProductListener'],
                [$b . 'Form\EventListener\ProductListener'],
                [$b . 'Security\Http\Firewall\ProductListener'],
            ]];
        yield 'event' => [OroCommercePreset::EVENT_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ProductEvent', 'Symfony\Contracts\EventDispatcher\Event'],
            [[$b . 'Event\ProductEvent', 'Symfony\Contracts\EventDispatcher\Event']]];
        yield 'form type' => [OroCommercePreset::FORM_TYPE_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ProductType', 'Symfony\Component\Form\AbstractType'],
            [
                [$b . 'Form\Type\ProductType', 'Symfony\Component\Form\AbstractType'],
                [$b . 'Datagrid\Form\Type\ProductType', 'Symfony\Component\Form\AbstractType'],
                [$b . 'Api\Form\ProductType', 'Symfony\Component\Form\AbstractType'],
            ]];
        yield 'form extension' => [OroCommercePreset::FORM_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ProductExtension', 'Symfony\Component\Form\AbstractTypeExtension'],
            [[$b . 'Form\Extension\ProductExtension', 'Symfony\Component\Form\AbstractTypeExtension']]];
        yield 'data transformer' => [OroCommercePreset::DATA_TRANSFORMER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\SortTransformer', null, ['Symfony\Component\Form\DataTransformerInterface']],
            [
                [$b . 'Form\DataTransformer\SortTransformer', null, ['Symfony\Component\Form\DataTransformerInterface']],
                [$b . 'Form\Transformer\SortTransformer', null, ['Symfony\Component\Form\DataTransformerInterface']],
            ]];
        yield 'form handler' => [OroCommercePreset::FORM_HANDLER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\OrderFormHandler', null, ['Oro\Bundle\FormBundle\Form\Handler\FormHandlerInterface']],
            [[$b . 'Form\Handler\OrderFormHandler', null, ['Oro\Bundle\FormBundle\Form\Handler\FormHandlerInterface']]]];
        yield 'constraint' => [OroCommercePreset::CONSTRAINT_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\UniqueSku', 'Symfony\Component\Validator\Constraint'],
            [
                [$b . 'Validator\Constraints\UniqueSku', 'Symfony\Component\Validator\Constraint'],
                [$b . 'Validator\Constraints\UniqueSkuValidator', 'Symfony\Component\Validator\ConstraintValidator'],
            ]];
        yield 'command' => [OroCommercePreset::COMMAND_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\CleanupCommand', null, [], ['Symfony\Component\Console\Attribute\AsCommand']],
            [
                [$b . 'Command\CleanupCommand', null, [], ['Symfony\Component\Console\Attribute\AsCommand']],
                [$b . 'Command\Cron\CleanupCommand', null, [], ['Symfony\Component\Console\Attribute\AsCommand']],
            ]];
        yield 'installer' => [OroCommercePreset::INSTALLER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\AcmeShopBundleInstaller', null, ['Oro\Bundle\MigrationBundle\Migration\Installation']],
            [[$b . 'Migrations\Schema\AcmeShopBundleInstaller', null, ['Oro\Bundle\MigrationBundle\Migration\Installation']]]];
        yield 'migration' => [OroCommercePreset::MIGRATION_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\AcmeShopBundle', null, ['Oro\Bundle\MigrationBundle\Migration\Migration']],
            [[$b . 'Migrations\Schema\v1_0\AcmeShopBundle', null, ['Oro\Bundle\MigrationBundle\Migration\Migration']]]];
        yield 'fixture' => [OroCommercePreset::FIXTURE_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
            [
                [$b . 'Migrations\Data\ORM\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
                [$b . 'Migrations\Data\Demo\ORM\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
                [$b . 'Tests\Functional\DataFixtures\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
                [$b . 'Tests\Functional\Fixtures\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
                [$b . 'Tests\Functional\Search\DataFixtures\LoadProducts', 'Doctrine\Common\DataFixtures\AbstractFixture'],
            ]];
        yield 'topic' => [OroCommercePreset::TOPIC_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ReindexTopic', 'Oro\Component\MessageQueue\Topic\AbstractTopic'],
            [[$b . 'Async\Topic\ReindexTopic', 'Oro\Component\MessageQueue\Topic\AbstractTopic']]];
        yield 'message processor' => [OroCommercePreset::MESSAGE_PROCESSOR_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\ReindexProcessor', null, ['Oro\Component\MessageQueue\Consumption\MessageProcessorInterface']],
            [
                [$b . 'Async\ReindexProcessor', null, ['Oro\Component\MessageQueue\Consumption\MessageProcessorInterface']],
                [$b . 'Async\Visibility\ReindexProcessor', null, ['Oro\Component\MessageQueue\Consumption\MessageProcessorInterface']],
            ]];
        yield 'acl voter' => [OroCommercePreset::ACL_VOTER_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\EditOrderVoter', 'Oro\Bundle\SecurityBundle\Acl\Voter\AbstractEntityVoter'],
            [[$b . 'Acl\Voter\EditOrderVoter', 'Oro\Bundle\SecurityBundle\Acl\Voter\AbstractEntityVoter']]];
        yield 'api processor' => [OroCommercePreset::API_PROCESSOR_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\FillPrice', null, ['Oro\Component\ChainProcessor\ProcessorInterface']],
            [[$b . 'Api\Processor\FillPrice', null, ['Oro\Component\ChainProcessor\ProcessorInterface']]]];
        yield 'twig extension' => [OroCommercePreset::TWIG_EXTENSION_MUST_RESIDE_IN_NAMESPACE,
            [$b . 'Misplaced\OrderExtension', 'Twig\Extension\AbstractExtension'],
            [[$b . 'Twig\OrderExtension', 'Twig\Extension\AbstractExtension']]];
    }

    public function testRegistersAKeyForEveryComponentOfTheTable(): void
    {
        $rules = Architecture::define()->withPreset(new OroCommercePreset())->getRules();
        $registered = array_values(array_filter(
            array_keys($rules),
            static fn (string $key): bool => str_starts_with($key, 'oro.'),
        ));

        self::assertCount(22, $registered);
    }

    /**
     * @param list<string> $implements
     * @param list<string> $attributes
     */
    private function node(string $className, ?string $extends = null, array $implements = [], array $attributes = []): ClassNode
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
            implements: $implements,
            attributes: $attributes,
        );
    }
}
