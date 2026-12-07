<?php

declare(strict_types=1);

namespace Cms89\Classifieds;

use Cms89\Cms\Plugins\Contracts\PluginBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

final class Cms89ClassifiedsBundle extends AbstractBundle implements PluginBundle
{
    public function pluginId(): string
    {
        return 'classifieds';
    }

    public function prependExtension(ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $container->prependExtensionConfig('doctrine', ['orm' => ['mappings' => ['Cms89Classifieds' => [
            'type' => 'xml',
            'is_bundle' => false,
            'dir' => $this->getPath().'/config/doctrine',
            'prefix' => 'Cms89\\Classifieds\\Domain',
        ]]]]);
        $container->prependExtensionConfig('doctrine_migrations', ['migrations_paths' => [
            'Cms89\\Classifieds\\Migrations' => $this->getPath().'/migrations',
        ]]);
        $container->prependExtensionConfig('framework', ['rate_limiter' => [
            'cms89_classifieds_submission' => ['policy' => 'sliding_window', 'limit' => 12, 'interval' => '15 minutes'],
            'cms89_classifieds_contact' => ['policy' => 'sliding_window', 'limit' => 5, 'interval' => '15 minutes'],
        ]]);
    }

    public function loadExtension(array $config, ContainerConfigurator $configurator, ContainerBuilder $container): void
    {
        $configurator->import('../config/services.php');
    }
}
