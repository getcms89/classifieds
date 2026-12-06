<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

/** Someone else changed the listing since it was loaded. */
final class ListingConflict extends \RuntimeException
{
}
