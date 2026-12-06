<?php

declare(strict_types=1);

namespace Cms89\Classifieds\UI;

use Cms89\Classifieds\Domain\Topic;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class SubmissionQuery
{
    public function __construct(
        #[Assert\Choice(choices: ['', 'general', 'rental', 'sale', 'donation', 'wanted', 'help'])]
        public string $intent = '',
        #[Assert\Length(max: 80)]
        #[Assert\Regex('/\A'.Topic::SLUG.'\z/')]
        public string $topic = '',
        public bool $changeTopic = false,
        public bool $select = false,
    ) {
    }
}
