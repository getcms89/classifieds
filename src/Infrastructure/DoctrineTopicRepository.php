<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use Cms89\Classifieds\Domain\Topic;
use Cms89\Classifieds\Domain\TopicConflict;
use Cms89\Classifieds\Domain\TopicRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\OptimisticLockException;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;

#[AsAlias(TopicRepository::class)]
final readonly class DoctrineTopicRepository implements TopicRepository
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

    public function save(Topic $topic, ?int $expectedVersion = null): void
    {
        try {
            if (null !== $expectedVersion) {
                $this->em->lock($topic, LockMode::OPTIMISTIC, $expectedVersion);
            }
            $this->em->persist($topic);
            $this->em->flush();
        } catch (OptimisticLockException|UniqueConstraintViolationException $conflict) {
            throw new TopicConflict('The topic changed or its slug is taken.', previous: $conflict);
        }
    }
}
