<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * OroCommerce bundles layout, derived from the namespaces of the oroinc platform, orocommerce and customer-portal
 * bundles. Every rule only applies inside a "<Vendor>\Bundle\<Name>Bundle\" namespace: classes elsewhere are never
 * reported. Experimental: adjust it from structarmed.php (skipRule() with the constants below, or the "components"
 * constructor argument).
 *
 * Oro 6 maps entities with PHP attributes; entities of older, annotation-mapped versions are not recognised.
 */
final class OroCommercePreset extends AbstractPlatformPreset
{
    public const BUNDLE_MUST_RESIDE_IN_NAMESPACE = 'oro.bundle_class.must_reside_in_namespace';

    public const DI_EXTENSION_MUST_RESIDE_IN_NAMESPACE = 'oro.di_extension.must_reside_in_namespace';

    public const COMPILER_PASS_MUST_RESIDE_IN_NAMESPACE = 'oro.compiler_pass.must_reside_in_namespace';

    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'oro.controller.must_reside_in_namespace';

    public const ENTITY_MUST_RESIDE_IN_NAMESPACE = 'oro.entity.must_reside_in_namespace';

    public const REPOSITORY_MUST_RESIDE_IN_NAMESPACE = 'oro.repository.must_reside_in_namespace';

    public const EVENT_LISTENER_MUST_RESIDE_IN_NAMESPACE = 'oro.event_listener.must_reside_in_namespace';

    public const EVENT_MUST_RESIDE_IN_NAMESPACE = 'oro.event.must_reside_in_namespace';

    public const FORM_TYPE_MUST_RESIDE_IN_NAMESPACE = 'oro.form_type.must_reside_in_namespace';

    public const FORM_EXTENSION_MUST_RESIDE_IN_NAMESPACE = 'oro.form_extension.must_reside_in_namespace';

    public const DATA_TRANSFORMER_MUST_RESIDE_IN_NAMESPACE = 'oro.data_transformer.must_reside_in_namespace';

    public const FORM_HANDLER_MUST_RESIDE_IN_NAMESPACE = 'oro.form_handler.must_reside_in_namespace';

    public const CONSTRAINT_MUST_RESIDE_IN_NAMESPACE = 'oro.constraint.must_reside_in_namespace';

    public const COMMAND_MUST_RESIDE_IN_NAMESPACE = 'oro.command.must_reside_in_namespace';

    public const INSTALLER_MUST_RESIDE_IN_NAMESPACE = 'oro.installer.must_reside_in_namespace';

    public const MIGRATION_MUST_RESIDE_IN_NAMESPACE = 'oro.migration.must_reside_in_namespace';

    public const FIXTURE_MUST_RESIDE_IN_NAMESPACE = 'oro.fixture.must_reside_in_namespace';

    public const TOPIC_MUST_RESIDE_IN_NAMESPACE = 'oro.topic.must_reside_in_namespace';

    public const MESSAGE_PROCESSOR_MUST_RESIDE_IN_NAMESPACE = 'oro.message_processor.must_reside_in_namespace';

    public const ACL_VOTER_MUST_RESIDE_IN_NAMESPACE = 'oro.acl_voter.must_reside_in_namespace';

    public const API_PROCESSOR_MUST_RESIDE_IN_NAMESPACE = 'oro.api_processor.must_reside_in_namespace';

    public const TWIG_EXTENSION_MUST_RESIDE_IN_NAMESPACE = 'oro.twig_extension.must_reside_in_namespace';

    private const BUNDLE_ROOT = '\\\Bundle\\\[A-Za-z0-9]+Bundle\\\\';

    public function platformName(): string
    {
        return 'oro';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Bundle class', ['Symfony\Component\HttpKernel\Bundle\Bundle'], $this->atBundleRoot()),
            Component::byAncestor('DI extension', [
                'Symfony\Component\HttpKernel\DependencyInjection\Extension',
                'Symfony\Component\DependencyInjection\Extension\Extension',
            ], $this->inBundle('DependencyInjection')),
            Component::byAncestor('Compiler pass', ['Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface'], $this->inBundle('DependencyInjection/Compiler', 'DependencyInjection/CompilerPass')),
            Component::byAncestor('Controller', ['Symfony\Bundle\FrameworkBundle\Controller\AbstractController'], $this->inBundle('Controller')),
            Component::byAttribute('Entity', ['Doctrine\ORM\Mapping\Entity'], $this->inBundle('Entity')),
            Component::byAncestor('Repository', [
                'Doctrine\ORM\EntityRepository',
                'Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository',
            ], $this->inBundle('Entity/Repository')),
            Component::byName('Event listener', '/Listener$/', $this->inBundle('EventListener', 'Entity/EntityListener', 'Form/EventListener', 'Datagrid', 'Event', 'Security', 'Http')),
            Component::byAncestor('Event', [
                Event::class,
                'Symfony\Component\EventDispatcher\Event',
            ], $this->inBundle('Event')),
            Component::byAncestor('Form type', ['Symfony\Component\Form\AbstractType'], $this->inBundle('Form/Type', 'Datagrid/Form/Type', 'Api/Form')),
            Component::byAncestor('Form extension', ['Symfony\Component\Form\AbstractTypeExtension'], $this->inBundle('Form/Extension')),
            Component::byAncestor('Data transformer', ['Symfony\Component\Form\DataTransformerInterface'], $this->inBundle('Form/DataTransformer', 'Form/Transformer', 'DataTransformer')),
            Component::byAncestor('Form handler', ['Oro\Bundle\FormBundle\Form\Handler\FormHandlerInterface'], $this->inBundle('Form/Handler')),
            Component::byAncestor('Constraint', [
                'Symfony\Component\Validator\Constraint',
                'Symfony\Component\Validator\ConstraintValidator',
            ], $this->inBundle('Validator/Constraints')),
            Component::byAttribute('Command', [AsCommand::class], $this->inBundle('Command')),
            Component::byAncestor('Installer', ['Oro\Bundle\MigrationBundle\Migration\Installation'], $this->inBundle('Migrations/Schema')),
            Component::byAncestor('Migration', ['Oro\Bundle\MigrationBundle\Migration\Migration'], $this->inBundle('Migrations/Schema')),
            Component::byAncestor('Fixture', ['Doctrine\Common\DataFixtures\AbstractFixture'], $this->inBundle('Migrations/Data', 'Tests/Functional/DataFixtures')),
            Component::byAncestor('Topic', ['Oro\Component\MessageQueue\Topic\AbstractTopic'], $this->inBundle('Async/Topic')),
            Component::byAncestor('Message processor', ['Oro\Component\MessageQueue\Consumption\MessageProcessorInterface'], $this->inBundle('Async')),
            Component::byAncestor('ACL voter', ['Oro\Bundle\SecurityBundle\Acl\Voter\AbstractEntityVoter'], $this->inBundle('Acl/Voter')),
            Component::byAncestor('API processor', ['Oro\Component\ChainProcessor\ProcessorInterface'], $this->inBundle('Api/Processor')),
            Component::byAncestor('Twig extension', ['Twig\Extension\AbstractExtension'], $this->inBundle('Twig')),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['src/'];
    }

    /**
     * Pattern accepting a class that is not inside a bundle at all, or one whose namespace continues, right after
     * the bundle root, with one of the folders ("Form/Type" means \Form\Type\ and anything below it). Case
     * insensitive: Oro itself writes both Datagrid and DataGrid.
     */
    private function inBundle(string ...$folders): string
    {
        $alternatives = implode('|', array_map(
            static fn (string $folder): string => str_replace('/', '\\\\', $folder) . '\\\\',
            $folders,
        ));

        return '/^(?!.*' . self::BUNDLE_ROOT . ')|' . self::BUNDLE_ROOT . '(?:' . $alternatives . ')/i';
    }

    /**
     * Like inBundle(), for a class that must sit directly in the bundle root namespace.
     */
    private function atBundleRoot(): string
    {
        return '/^(?!.*' . self::BUNDLE_ROOT . ')|' . self::BUNDLE_ROOT . '[A-Za-z0-9]+$/';
    }
}
