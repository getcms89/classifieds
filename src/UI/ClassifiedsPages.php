<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Cms\Content\Contracts\BlockPage;
use Cms89\Cms\Content\Contracts\BlockPages;
use Cms89\Cms\Content\Contracts\PagePresentation;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

final readonly class ClassifiedsPages
{
    public function __construct(private BlockPages $pages)
    {
    }

    public function mount(?string $pageSlug): ?BlockPage
    {
        if (null === $pageSlug) {
            return null;
        }

        return $this->pages->mount($pageSlug, ClassifiedsPlugin::LISTINGS_BLOCK) ?? throw new NotFoundHttpException();
    }

    public function present(?BlockPage $mount, string $template, array $parameters): PagePresentation
    {
        if (null === $mount) {
            return new PagePresentation($template, $parameters);
        }

        return new PagePresentation($template, $parameters + [
            'pageSlug' => $mount->page->slug,
            'boardUrl' => $mount->url,
            'boardLabel' => $mount->page->title,
            'boardNoIndex' => $mount->page->seo['noIndex'] ?? false,
            'breadcrumb_parents' => [['label' => $mount->page->title, 'url' => $mount->url]],
        ]);
    }
}
