<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Application;

use Cms89\Classifieds\Domain\PhotoStorageUnavailable;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/** Keeps listing photos outside the public directory, keyed by a random identifier. */
interface PhotoStorage
{
    /** @throws PhotoStorageUnavailable when the photo cannot be written */
    public function store(UploadedFile $upload): string;

    public function path(string $key): string;

    public function remove(string $key): void;
}
