<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

enum ListingStatus: string
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
}
