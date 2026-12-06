<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use App\Content\Contracts\DynamicBlockType;
use App\Content\Contracts\EditorBlockProvider;
use App\Plugins\Contracts\PluginContribution;
use App\Shared\Error\UserFacingError;
use Cms89\Classifieds\ClassifiedsPlugin;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.document_block_type')]
#[AutoconfigureTag('app.editor_block_provider')]
final class ClassifiedsBlock implements DynamicBlockType, EditorBlockProvider, PluginContribution
{
    public const string NAME = 'classifieds.listings';

    public function name(): string
    {
        return self::NAME;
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
            'name' => self::NAME, 'plugin' => ClassifiedsPlugin::ID, 'label' => 'Classified listings', 'glyph' => '▤',
            'description' => 'The searchable board of published classifieds with category filters.',
            'keywords' => 'classifieds announcements listing annonces petites vente don',
            'maxInstances' => $this->maxInstances(), 'defaults' => [], 'fields' => [],
        ]];
    }
}
