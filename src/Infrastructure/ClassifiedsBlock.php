<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Cms\Content\Contracts\DynamicBlockType;
use Cms89\Cms\Content\Contracts\EditorBlockProvider;
use Cms89\Cms\Plugins\Contracts\PluginContribution;
use Cms89\Cms\Shared\Error\UserFacingError;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.document_block_type')]
#[AutoconfigureTag('app.editor_block_provider')]
final class ClassifiedsBlock implements DynamicBlockType, EditorBlockProvider, PluginContribution
{
    public function name(): string
    {
        return ClassifiedsPlugin::LISTINGS_BLOCK;
    }

    public function pluginId(): string
    {
        return ClassifiedsPlugin::ID;
    }

    public function maxInstances(): int
    {
        return 1;
    }

    public function normalize(array $settings): array
    {
        if ([] !== $settings) {
            throw new UserFacingError('The listings block uses shared settings.');
        }

        return [];
    }

    public function blocks(): array
    {
        return [[
            'name' => ClassifiedsPlugin::LISTINGS_BLOCK, 'plugin' => ClassifiedsPlugin::ID, 'label' => 'Classified listings', 'glyph' => '▤',
            'description' => 'The searchable board of published classifieds with category filters.',
            'keywords' => 'classifieds announcements listing annonces petites vente don',
            'maxInstances' => $this->maxInstances(), 'defaults' => [], 'fields' => [],
        ]];
    }
}
