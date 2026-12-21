<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Shopware 6 plugins layout. Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class ShopwarePreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'shopware.controller.must_reside_in_namespace';

    public const ENTITY_DEFINITION_MUST_RESIDE_IN_NAMESPACE = 'shopware.entity_definition.must_reside_in_namespace';

    public const SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE = 'shopware.subscriber.must_reside_in_namespace';

    public const SCHEDULED_TASK_MUST_RESIDE_IN_NAMESPACE = 'shopware.scheduled_task.must_reside_in_namespace';

    public const MIGRATION_MUST_RESIDE_IN_NAMESPACE = 'shopware.migration.must_reside_in_namespace';

    public const COMMAND_MUST_RESIDE_IN_NAMESPACE = 'shopware.command.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'shopware';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Controller', ['Symfony\Bundle\FrameworkBundle\Controller\AbstractController', 'Shopware\Storefront\Controller\StorefrontController'], '/\\\Controller\\\/'),
            Component::byAncestor('Entity definition', ['Shopware\Core\Framework\DataAbstractionLayer\EntityDefinition'], '/\\\(Content|Entity)\\\/'),
            Component::byAncestor('Subscriber', [EventSubscriberInterface::class], '/\\\Subscriber\\\/'),
            Component::byAncestor('Scheduled task', ['Shopware\Core\Framework\MessageQueue\ScheduledTask\ScheduledTask'], '/\\\ScheduledTask\\\/'),
            Component::byAncestor('Migration', ['Shopware\Core\Framework\Migration\MigrationStep'], '/\\\Migration\\\/'),
            Component::byAttribute('Command', [AsCommand::class], '/\\\Command\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['custom/plugins/', 'src/'];
    }
}
