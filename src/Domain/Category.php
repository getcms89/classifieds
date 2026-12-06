<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

enum Category: string
{
    case General = 'general';
    case Rental = 'rental';
    case Donation = 'donation';
    case Sale = 'sale';
    case Wanted = 'wanted';
    case Help = 'help';
}
