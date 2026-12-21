<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Akeneo PIM bundles layout. Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class AkeneoPreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'akeneo.controller.must_reside_in_namespace';

    public const REPOSITORY_MUST_RESIDE_IN_NAMESPACE = 'akeneo.repository.must_reside_in_namespace';

    public const COMMAND_MUST_RESIDE_IN_NAMESPACE = 'akeneo.command.must_reside_in_namespace';

    public const READER_MUST_RESIDE_IN_NAMESPACE = 'akeneo.reader.must_reside_in_namespace';

    public const PROCESSOR_MUST_RESIDE_IN_NAMESPACE = 'akeneo.processor.must_reside_in_namespace';

    public const WRITER_MUST_RESIDE_IN_NAMESPACE = 'akeneo.writer.must_reside_in_namespace';

    public const EVENT_SUBSCRIBER_MUST_RESIDE_IN_NAMESPACE = 'akeneo.event_subscriber.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'akeneo';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byName('Controller', '/Controller$/', '/\\\Controller\\\/'),
            Component::byName('Repository', '/Repository$/', '/\\\Repository\\\/'),
            Component::byAncestor('Command', [Command::class], '/\\\Command\\\/'),
            Component::byAncestor('Reader', ['Akeneo\Tool\Component\Batch\Item\ItemReaderInterface'], '/\\\Reader\\\/'),
            Component::byAncestor('Processor', ['Akeneo\Tool\Component\Batch\Item\ItemProcessorInterface'], '/\\\Processor\\\/'),
            Component::byAncestor('Writer', ['Akeneo\Tool\Component\Batch\Item\ItemWriterInterface'], '/\\\Writer\\\/'),
            Component::byAncestor('Event subscriber', [EventSubscriberInterface::class], '/\\\EventSubscriber\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['src/'];
    }
}
