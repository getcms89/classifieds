<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use App\Admin\Contracts\AttentionItem;
use App\Admin\Contracts\AttentionProvider;
use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Classifieds\Domain\ListingRepository;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('cms89.admin_attention')]
final readonly class ClassifiedsAttention implements AttentionProvider
{
    public function __construct(private ListingRepository $listings)
    {
    }

    public function items(): array
    {
        return [new AttentionItem(
            'classifieds.pending',
            'Pending listings',
            $this->listings->pendingCount(new \DateTimeImmutable()),
            'admin_classifieds',
            ['status' => 'pending'],
            'Review listings awaiting a decision.',
            'admin_classifieds',
            ClassifiedsPlugin::ID,
        )];
    }
}
