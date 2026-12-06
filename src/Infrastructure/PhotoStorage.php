<?php

declare(strict_types=1);

namespace Cms89\Classifieds\Infrastructure;

use App\Shared\Error\UserFacingError;
use Cms89\Classifieds\Domain\PhotoStorageUnavailable;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOExceptionInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints\Image;

final readonly class PhotoStorage
{
    public const int LIMIT = 4;

    public function __construct(
        private Filesystem $filesystem,
        private LoggerInterface $logger,
        #[Autowire('%kernel.project_dir%/var/classifieds_photos_%kernel.environment%')] private string $directory,
    ) {
    }

    public static function constraint(): Image
    {
        return new Image(
            maxSize: '4M',
            extensions: ['jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'], 'webp' => ['image/webp']],
            maxWidth: 6000, maxHeight: 6000, maxPixels: 12000000,
        );
    }

    public function store(UploadedFile $upload): string
    {
        $source = match ($upload->getMimeType()) {
            'image/jpeg' => @imagecreatefromjpeg($upload->getPathname()),
            'image/png' => @imagecreatefrompng($upload->getPathname()),
            'image/webp' => @imagecreatefromwebp($upload->getPathname()),
            default => false,
        };
        if (false === $source) {
            throw new UserFacingError('The image could not be decoded.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $scale = min(1, 1600 / max($width, $height));
        $image = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagecopyresampled($image, $source, 0, 0, 0, 0, imagesx($image), imagesy($image), $width, $height);
        unset($source);
        if ('image/jpeg' === $upload->getMimeType() && \function_exists('exif_read_data')) {
            $orientation = (int) (@exif_read_data($upload->getPathname(), 'IFD0')['Orientation'] ?? 1);
            if (in_array($orientation, [2, 4, 5, 7], true)) {
                imageflip($image, IMG_FLIP_HORIZONTAL);
            }
            $angle = match ($orientation) {
                3, 4 => 180,
                5, 8 => 90,
                6, 7 => -90,
                default => 0,
            };
            if (0 !== $angle) {
                $image = imagerotate($image, $angle, 0);
            }
        }

        $key = bin2hex(random_bytes(16));
        try {
            $this->filesystem->mkdir($this->directory, 0700);
            if (!@imagewebp($image, $this->path($key), 82) || !@filesize($this->path($key))) {
                throw new PhotoStorageUnavailable('Invalid WebP output.');
            }
        } catch (IOExceptionInterface|PhotoStorageUnavailable $error) {
            $this->remove($key);
            $this->logger->error('Could not write a classifieds photo.', ['exception' => $error]);
            throw new PhotoStorageUnavailable('Photo storage is unavailable.', previous: $error);
        }

        return $key;
    }

    public function path(string $key): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\z/', $key)) {
            throw new \InvalidArgumentException('Invalid photo identifier.');
        }

        return $this->directory.'/'.$key.'.webp';
    }

    public function remove(string $key): void
    {
        try {
            $this->filesystem->remove($this->path($key));
        } catch (IOExceptionInterface $error) {
            $this->logger->error('Could not remove a classifieds photo.', ['exception' => $error]);
        }
    }
}
