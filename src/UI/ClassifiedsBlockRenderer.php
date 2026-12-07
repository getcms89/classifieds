<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Cms\Content\Contracts\BlockPresentation;
use Cms89\Cms\Content\Contracts\DynamicBlockRenderer;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.document_block_renderer')]
final readonly class ClassifiedsBlockRenderer implements DynamicBlockRenderer
{
    public function __construct(private BoardView $board)
    {
    }

    public function name(): string
    {
        return ClassifiedsPlugin::LISTINGS_BLOCK;
    }

    public function present(array $settings, array $context): BlockPresentation
    {
        $preview = (bool) ($context['mediaPreview'] ?? false);
        $query = $preview ? new BrowseQuery() : $this->board->blockQuery();

        return new BlockPresentation('@Cms89Classifieds/collection.html.twig', $this->board->collection($query, $context['paginationUrl'] ?? null, $preview)
            + ['pageSlug' => $context['pageSlug'] ?? null]);
    }
}
