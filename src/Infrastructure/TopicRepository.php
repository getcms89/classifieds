<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use Cms89\Classifieds\Domain\Topic;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TopicRepository
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function find(string $slug): ?Topic
    {
        return $this->em->find(Topic::class, $slug);
    }

    /** @return list<Topic> */
    public function all(bool $activeOnly = false): array
    {
        return $this->em->getRepository(Topic::class)->findBy($activeOnly ? ['active' => true] : [], ['label' => 'ASC']);
    }

    public function save(Topic $topic, ?int $version = null): void
    {
        if (null !== $version) {
            $this->em->lock($topic, LockMode::OPTIMISTIC, $version);
        }
        $this->em->persist($topic);
        $this->em->flush();
    }
}
