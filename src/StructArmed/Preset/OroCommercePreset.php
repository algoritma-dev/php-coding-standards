<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * OroCommerce bundles layout. Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class OroCommercePreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'oro.controller.must_reside_in_namespace';

    public const ENTITY_MUST_RESIDE_IN_NAMESPACE = 'oro.entity.must_reside_in_namespace';

    public const REPOSITORY_MUST_RESIDE_IN_NAMESPACE = 'oro.repository.must_reside_in_namespace';

    public const EVENT_LISTENER_MUST_RESIDE_IN_NAMESPACE = 'oro.event_listener.must_reside_in_namespace';

    public const FORM_TYPE_MUST_RESIDE_IN_NAMESPACE = 'oro.form_type.must_reside_in_namespace';

    public const MIGRATION_MUST_RESIDE_IN_NAMESPACE = 'oro.migration.must_reside_in_namespace';

    public const COMMAND_MUST_RESIDE_IN_NAMESPACE = 'oro.command.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'oro';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Controller', ['Symfony\Bundle\FrameworkBundle\Controller\AbstractController'], '/\\\Controller\\\/'),
            Component::byAttribute('Entity', ['Doctrine\ORM\Mapping\Entity'], '/\\\Entity\\\/'),
            Component::byAncestor('Repository', ['Doctrine\ORM\EntityRepository'], '/\\\Entity\\\Repository\\\/'),
            Component::byName('Event listener', '/Listener$/', '/\\\EventListener\\\/'),
            Component::byAncestor('Form type', ['Symfony\Component\Form\AbstractType'], '/\\\Form\\\Type\\\/'),
            Component::byAncestor('Migration', ['Oro\Bundle\MigrationBundle\Migration\Migration'], '/\\\Migrations\\\Schema\\\/'),
            Component::byAttribute('Command', [AsCommand::class], '/\\\Command\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['src/'];
    }
}
