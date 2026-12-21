<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Preset;

use Algoritma\CodingStandards\StructArmed\Component;
use Symfony\Component\Console\Command\Command;

/**
 * Magento 2 modules layout (app/code). Experimental: the component table is a draft, adjust it from structarmed.php
 * (skipRule() with the constants below, or the "components" constructor argument).
 */
final class MagentoPreset extends AbstractPlatformPreset
{
    public const CONTROLLER_MUST_RESIDE_IN_NAMESPACE = 'magento.controller.must_reside_in_namespace';

    public const BLOCK_MUST_RESIDE_IN_NAMESPACE = 'magento.block.must_reside_in_namespace';

    public const OBSERVER_MUST_RESIDE_IN_NAMESPACE = 'magento.observer.must_reside_in_namespace';

    public const PLUGIN_MUST_RESIDE_IN_NAMESPACE = 'magento.plugin.must_reside_in_namespace';

    public const SETUP_PATCH_MUST_RESIDE_IN_NAMESPACE = 'magento.setup_patch.must_reside_in_namespace';

    public const MODEL_MUST_RESIDE_IN_NAMESPACE = 'magento.model.must_reside_in_namespace';

    public const CONSOLE_COMMAND_MUST_RESIDE_IN_NAMESPACE = 'magento.console_command.must_reside_in_namespace';

    public function platformName(): string
    {
        return 'magento';
    }

    protected function platformComponents(): array
    {
        return [
            Component::byAncestor('Controller', ['Magento\Framework\App\ActionInterface', 'Magento\Framework\App\Action\Action', 'Magento\Backend\App\Action', 'Magento\Framework\App\Action\HttpGetActionInterface', 'Magento\Framework\App\Action\HttpPostActionInterface'], '/\\\Controller\\\/'),
            Component::byAncestor('Block', ['Magento\Framework\View\Element\AbstractBlock', 'Magento\Framework\View\Element\Template', 'Magento\Backend\Block\Template'], '/\\\Block\\\/'),
            Component::byAncestor('Observer', ['Magento\Framework\Event\ObserverInterface'], '/\\\Observer\\\/'),
            Component::byName('Plugin', '/Plugin$/', '/\\\Plugin\\\/'),
            Component::byAncestor('Setup patch', ['Magento\Framework\Setup\Patch\DataPatchInterface', 'Magento\Framework\Setup\Patch\SchemaPatchInterface'], '/\\\Setup\\\Patch\\\/'),
            Component::byAncestor('Model', ['Magento\Framework\Model\AbstractModel', 'Magento\Framework\Model\AbstractExtensibleModel'], '/\\\Model\\\/'),
            Component::byAncestor('Console command', [Command::class], '/\\\Console\\\/'),
        ];
    }

    protected function platformSourcePaths(): array
    {
        return ['app/code/'];
    }
}
