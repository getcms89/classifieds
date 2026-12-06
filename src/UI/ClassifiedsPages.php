<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use App\Content\Contracts\BlockPage;
use App\Content\Contracts\BlockPages;
use App\Content\Contracts\PagePresentation;
use Cms89\Classifieds\Infrastructure\ClassifiedsBlock;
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

        return $this->pages->mount($pageSlug, ClassifiedsBlock::NAME) ?? throw new NotFoundHttpException();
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
