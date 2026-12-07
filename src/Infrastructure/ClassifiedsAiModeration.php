<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use Cms89\Classifieds\ClassifiedsPlugin;
use Cms89\Classifieds\Domain\ListingRepository;
use Cms89\Classifieds\Domain\ListingStatus;
use Cms89\Cms\Plugins\Contracts\AiModerationSubject;
use Cms89\Cms\Plugins\Contracts\AiModerationSubmission;
use Cms89\Cms\Plugins\Contracts\PluginManager;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.ai_moderation_subject')]
final readonly class ClassifiedsAiModeration implements AiModerationSubject
{
    public function __construct(private ListingRepository $listings, private PluginManager $plugins)
    {
    }

    public function pluginId(): string
    {
        return ClassifiedsPlugin::ID;
    }

    public function reviewRoute(): string
    {
        return 'admin_classifieds_review';
    }

    public function pending(string $id): ?AiModerationSubmission
    {
        $listing = $this->listings->fresh($id);
        if (null === $listing || ListingStatus::Pending !== $listing->getStatus() || !$listing->isEditable(new \DateTimeImmutable())) {
            return null;
        }

        return new AiModerationSubmission('classified ad', $listing->getTitle(), $listing->getVersion(), [
            'Title' => $listing->getTitle(),
            'Description' => $listing->getDescription(),
            'Category' => $listing->getCategory()->value,
        ] + (null === $listing->getTopic() ? [] : ['Topic' => $listing->getTopic()->getLabel()]), $this->plugins->settings(ClassifiedsPlugin::ID)['locale']);
    }
}
