<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Application;

use App\Shared\Error\UserFacingError;
use Cms89\Classifieds\Domain\Category;
use Cms89\Classifieds\Domain\Listing;
use Cms89\Classifieds\Domain\ListingContent;
use Cms89\Classifieds\Domain\ListingStatus;
use Cms89\Classifieds\Domain\Topic;
use Cms89\Classifieds\Infrastructure\PhotoStorage;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final readonly class ListingWorkflow
{
    public function __construct(
        private EntityManagerInterface $em,
        private PhotoStorage $photos,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * @param list<UploadedFile> $uploads
     * @param list<string>       $remove
     */
    public function save(
        Listing $listing,
        ListingContent $content,
        array $uploads,
        array $remove,
        \DateTimeImmutable $now,
        ?int $version = null,
        ?Topic $topic = null,
        ?Category $category = null,
    ): void {
        if (null !== $version) {
            $this->em->lock($listing, LockMode::OPTIMISTIC, $version);
        }
        $old = $listing->getPhotos();
        if ([] !== array_diff($remove, $old)) {
            throw new UserFacingError('A photo was already removed.');
        }
        $remaining = array_values(array_diff($old, $remove));
        if (count($remaining) + count($uploads) > PhotoStorage::LIMIT) {
            throw new UserFacingError('Choose at most four photos for a listing.');
        }
        $added = [];
        try {
            foreach ($uploads as $file) {
                $errors = $this->validator->validate($file, PhotoStorage::constraint());
                if (count($errors) > 0) {
                    throw new UserFacingError((string) $errors[0]->getMessage());
                }
                $added[] = $this->photos->store($file);
            }
            $listing->revise($content, [...$remaining, ...$added], $now, $topic, $category);
            $this->em->persist($listing);
            $this->em->flush();
        } catch (\Throwable $error) {
            foreach ($added as $key) {
                $this->photos->remove($key);
            }
            if ($this->em->isOpen()) {
                $this->em->clear();
            }
            throw $error;
        }

        foreach ($remove as $key) {
            $this->photos->remove($key);
        }
    }

    public function moderate(
        Listing $listing,
        ListingStatus $decision,
        int $version,
        \DateTimeImmutable $now,
        int $lifetime,
    ): void {
        $this->em->lock($listing, LockMode::OPTIMISTIC, $version);
        $listing->moderate($decision, $now, $lifetime);
        $this->em->flush();
    }
}
