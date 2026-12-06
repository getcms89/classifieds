<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\Domain\ListingStatus;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class AdminQuery
{
    public function __construct(
        #[Assert\Range(min: 1, max: 10000)]
        public int $page = 1,
        #[Assert\Choice(choices: ['pending', 'published', 'rejected', 'withdrawn', 'expired', 'all'])]
        public string $status = 'pending',
        #[Assert\Length(max: 100)]
        public string $classifiedsSearch = '',
    ) {
    }

    public function listingStatus(): ?ListingStatus
    {
        return ListingStatus::tryFrom($this->status);
    }

    /** @return array{status?: string, page?: int, classifiedsSearch?: string} */
    public function parameters(?string $status = null, ?int $page = null): array
    {
        $status ??= $this->status;
        $page ??= $this->page;
        $search = trim($this->classifiedsSearch);

        return array_filter([
            'status' => 'pending' === $status ? null : $status,
            'page' => $page > 1 ? $page : null,
            'classifiedsSearch' => '' === $search ? null : $search,
        ], static fn (string|int|null $value): bool => null !== $value);
    }
}
