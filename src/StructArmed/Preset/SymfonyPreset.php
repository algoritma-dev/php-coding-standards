<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Symfony application layout. Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class SymfonyPreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'symfony.controller.must_reside_in_namespace';

    public const ENTITY_MUST_RESIDE_IN_NAMESPACE = 'symfony.entity.must_reside_in_namespace';

    public const REPOSITORY_MUST_RESIDE_IN_NAMESPACE = 'symfony.repository.must_reside_in_namespace';

    public const COMMAND_MUST_RESIDE_IN_NAMESPACE = 'symfony.command.must_reside_in_namespace';

    public const EVENT_SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE = 'symfony.event_subscriber.must_reside_in_namespace';

    public const MESSAGE_HANDLER_MUST_RESIDE_IN_NAMESPACE = 'symfony.message_handler.must_reside_in_namespace';

    public const FORM_TYPE_MUST_RESIDE_IN_NAMESPACE = 'symfony.form_type.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'symfony';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Controller', ['Symfony\Bundle\FrameworkBundle\Controller\AbstractController'], '/\\\Controller\\\/'),
            Component::byAttribute('Entity', ['Doctrine\ORM\Mapping\Entity'], '/\\\Entity\\\/'),
            Component::byAncestor('Repository', ['Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository'], '/\\\Repository\\\/'),
            Component::byAttribute('Command', [AsCommand::class], '/\\\Command\\\/'),
            Component::byAncestor('EventSubscriber', [EventSubscriberInterface::class], '/\\\EventSubscriber\\\/'),
            Component::byAttribute('MessageHandler', ['Symfony\Component\Messenger\Attribute\AsMessageHandler'], '/\\\MessageHandler\\\/'),
            Component::byAncestor('Form type', ['Symfony\Component\Form\AbstractType'], '/\\\Form\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['src/'];
    }

    protected function layers(): array
    {
        return [
            'Controller' => 'src/Controller/',
            'Entity' => 'src/Entity/',
            'Repository' => 'src/Repository/',
            'Service' => 'src/Service/',
        ];
    }

    protected function ruleset(): array
    {
        return [
            'Controller' => ['Service', 'Entity', 'Repository'],
            'Repository' => ['Entity'],
            'Entity' => [],
        ];
    }
}
