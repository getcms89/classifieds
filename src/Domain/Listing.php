<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

use App\Shared\Error\UserFacingError;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugin_classifieds_listings')]
#[ORM\Index(name: 'classifieds_status_dates', fields: ['status', 'publishedAt', 'expiresAt'])]
#[ORM\Index(name: 'classifieds_owner_date', fields: ['ownerId', 'submittedAt'])]
#[ORM\Index(name: 'classifieds_topic', columns: ['topic_slug'])]
final class Listing
{
    #[ORM\Id]
    #[ORM\Column(length: 32)]
    private string $id;

    #[ORM\Column(enumType: ListingStatus::class, length: 20)]
    private ListingStatus $status = ListingStatus::Pending;

    #[ORM\Column(length: 120)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $description;

    #[ORM\Column(length: 60)]
    private string $author;

    #[ORM\Column(type: Types::TEXT, options: ['default' => ''])]
    private string $searchText;

    /** @var array<string, string|int|null> */
    #[ORM\Column(type: Types::JSON)]
    private array $details;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(name: 'topic_slug', referencedColumnName: 'slug', nullable: true)]
    private ?Topic $topic = null;

    /** @var array<string, string>|null */
    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $topicValues = null;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $photos = [];

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $publishedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    #[ORM\Version]
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 1])]
    private int $version = 1;

    public function __construct(
        #[ORM\Column(length: 32)]
        private string $ownerId,
        #[ORM\Column(enumType: Category::class, length: 20)]
        private Category $category,
        #[ORM\Column(length: 3)]
        private string $currency,
        #[ORM\Column]
        private \DateTimeImmutable $submittedAt,
        ListingContent $content,
        ?Topic $topic = null,
    ) {
        $this->id = bin2hex(random_bytes(16));
        $this->replaceContent($content, $topic, $this->category);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getOwnerId(): string
    {
        return $this->ownerId;
    }

    public function getCategory(): Category
    {
        return $this->category;
    }

    public function getTopic(): ?Topic
    {
        return $this->topic;
    }

    /** @return list<array{label: string, value: string}> */
    public function getTopicDetails(): array
    {
        $details = [];
        foreach ($this->topic?->getFields() ?? [] as $key => $field) {
            if (isset($this->topicValues[$key])) {
                $details[] = ['label' => $field->label, 'value' => $this->topicValues[$key]];
            }
        }

        return $details;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    /** @return array<string, string|int|null> */
    public function getDetails(): array
    {
        return $this->details;
    }

    /** @return list<string> */
    public function getPhotos(): array
    {
        return $this->photos;
    }

    public function getStatus(): ListingStatus
    {
        return $this->status;
    }

    public function getSubmittedAt(): \DateTimeImmutable
    {
        return $this->submittedAt;
    }

    public function getPublishedAt(): ?\DateTimeImmutable
    {
        return $this->publishedAt;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function getVersion(): int
    {
        return $this->version;
    }

    public function content(bool $includeTopicValues = true, bool $includeCategoryValues = true): ListingContent
    {
        $details = $includeCategoryValues ? $this->details : [];

        return new ListingContent(
            $this->title, $this->description, $this->author,
            ListingContent::decimal($details['price'] ?? null), $details['itemCondition'] ?? null,
            $details['pickup'] ?? null, ListingContent::decimal($details['maxBudget'] ?? null),
            $details['helpDirection'] ?? null, $details['availability'] ?? null,
            $includeTopicValues ? $this->topicValues ?? [] : [], $details['rentalPeriod'] ?? null,
        );
    }

    public function isPublished(\DateTimeImmutable $now): bool
    {
        return ListingStatus::Published === $this->status && !$this->isExpired($now);
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return null !== $this->expiresAt && $this->expiresAt <= $now;
    }

    public function isEditable(\DateTimeImmutable $now): bool
    {
        return in_array($this->status, [ListingStatus::Pending, ListingStatus::Published], true)
            && !$this->isExpired($now);
    }

    /** @param list<string> $photos */
    public function revise(
        ListingContent $content,
        array $photos,
        \DateTimeImmutable $now,
        ?Topic $topic = null,
        ?Category $category = null,
    ): void {
        if (!$this->isEditable($now) || count($photos) > 4) {
            throw new UserFacingError('The listing cannot be edited or has too many photos.');
        }
        $oldContent = (array) $this->content();
        $oldPhotos = $this->photos;
        $oldTopic = $this->topic?->getSlug();
        $oldCategory = $this->category;
        $this->replaceContent($content, $topic ?? $this->topic, $category ?? $this->category);
        $this->photos = $photos;
        if ($oldCategory !== $this->category || $oldPhotos !== $photos || $oldTopic !== $this->topic?->getSlug() || $oldContent !== (array) $this->content()) {
            $this->status = ListingStatus::Pending;
        }
    }

    public function moderate(ListingStatus $decision, \DateTimeImmutable $now, int $lifetime): void
    {
        if (!$this->isEditable($now)
            || (ListingStatus::Pending !== $this->status && ListingStatus::Withdrawn !== $decision)
            || ListingStatus::Pending === $decision) {
            throw new UserFacingError('The listing is no longer available for that action.');
        }
        if (ListingStatus::Published === $decision) {
            $this->publishedAt ??= $now;
            $this->expiresAt ??= $now->add(new \DateInterval('P'.$lifetime.'D'));
        }
        $this->status = $decision;
    }

    private function replaceContent(ListingContent $content, ?Topic $topic, Category $category): void
    {
        $sameTopic = $this->topic?->getSlug() === $topic?->getSlug();
        if ((null !== $topic && !$sameTopic && !$topic->isActive()) || (null === $topic && [] !== $content->topicValues)) {
            throw new UserFacingError('The listing topic is unavailable.');
        }

        $values = $topic?->normalizeValues($content->topicValues, $sameTopic ? $this->topicValues ?? [] : []) ?? [];
        if (Category::Rental === $category && null !== $content->rentalPeriod && !in_array($content->rentalPeriod, ListingContent::RENTAL_PERIODS, true)) {
            throw new UserFacingError('Choose a valid rental period.');
        }
        $details = match ($category) {
            Category::General => [],
            Category::Rental => ['price' => ListingContent::cents($content->price), 'rentalPeriod' => null === $content->price ? null : $content->rentalPeriod],
            Category::Sale => ['price' => ListingContent::cents($content->price), 'itemCondition' => $content->itemCondition],
            Category::Donation => ['itemCondition' => $content->itemCondition, 'pickup' => $content->pickup],
            Category::Wanted => ['maxBudget' => ListingContent::cents($content->maxBudget)],
            Category::Help => ['helpDirection' => $content->helpDirection, 'availability' => $content->availability],
        };

        $this->category = $category;
        $this->topic = $topic;
        $this->topicValues = [] === $values ? null : $values;
        $this->title = trim($content->title);
        $this->description = trim($content->description);
        $this->author = trim($content->author);
        $this->searchText = SearchText::fold($this->title.' '.$this->description);
        $this->details = $details;
    }
}
