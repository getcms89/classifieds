<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Domain;

interface TopicRepository
{
    public function find(string $slug): ?Topic;

    /** @return list<Topic> */
    public function all(bool $activeOnly = false): array;

    /**
     * Stores the topic. With an expected version, it must still have that version.
     *
     * @throws TopicConflict when someone else changed the topic first or took its slug
     */
    public function save(Topic $topic, ?int $expectedVersion = null): void;
}
