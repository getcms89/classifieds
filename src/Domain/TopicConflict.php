<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

/** Someone else changed the topic since it was loaded, or took its slug. */
final class TopicConflict extends \RuntimeException
{
}
