<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class PagedQuery
{
    public function __construct(
        #[Assert\Range(min: 1, max: 10000)]
        public int $page = 1,
        #[Assert\Choice(choices: ['pending', 'published', 'rejected', 'withdrawn', 'all'])]
        public string $status = 'pending',
    ) {
    }
}
