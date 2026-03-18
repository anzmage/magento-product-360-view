<?php
/**
 * Copyright (c) 2026 Ansyori
 */

/**
 * @category Ansyori
 * @package Ansyori_Product360
 * @license MIT
 *
 * @author Ansyori <ansyori@kemana.com>
 */

declare(strict_types=1);

namespace Ansyori\Product360\Model;

use Magento\Catalog\Model\Product\Media\Config as MediaConfig;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\Filesystem;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\MediaStorage\Helper\File\Storage\Database;
use Magento\MediaStorage\Model\File\Uploader;

/**
 * Manager for decoding, normalizing, and persisting product 360 media data.
 */
class Product360MediaManager
{
    public const ATTRIBUTE_CODE = 'product_360_view';

    private Json $json;

    private MediaConfig $mediaConfig;

    private Database $fileStorageDb;

    private \Magento\Framework\Filesystem\Directory\WriteInterface $mediaDirectory;

    /**
     * Initialize class dependencies.
     *
     * @param Json $json
     * @param MediaConfig $mediaConfig
     * @param Database $fileStorageDb
     * @param Filesystem $filesystem
     */
    public function __construct(
        Json $json,
        MediaConfig $mediaConfig,
        Database $fileStorageDb,
        Filesystem $filesystem
    ) {
        $this->json = $json;
        $this->mediaConfig = $mediaConfig;
        $this->fileStorageDb = $fileStorageDb;
        $this->mediaDirectory = $filesystem->getDirectoryWrite(DirectoryList::MEDIA);
    }

    /**
     * Decode stored or posted product 360 value to normalized array structure.
     *
     * @param mixed $value
     * @return array<string, array<int, array<string, int|string>>>|null
     */
    public function decode(mixed $value): ?array
    {
        if (is_array($value)) {
            return $this->normalizeDecodedValue($value);
        }

        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            $decoded = $this->json->unserialize($value);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }

        return is_array($decoded) ? $this->normalizeDecodedValue($decoded) : null;
    }

    /**
     * Encode posted product 360 data to JSON string for EAV storage.
     *
     * @param mixed $value
     * @return string|null
     * @throws FileSystemException
     */
    public function encodeForStorage(mixed $value): ?string
    {
        $decoded = $this->decode($value);

        if (!$decoded || empty($decoded['images'])) {
            return null;
        }

        $images = [];
        foreach ($decoded['images'] as $image) {
            if (!is_array($image) || !empty($image['removed'])) {
                continue;
            }

            $file = trim((string) ($image['file'] ?? ''));
            if ($file === '') {
                continue;
            }

            if ($this->isTemporaryFile($file)) {
                $file = $this->moveImageFromTmp($file);
            } else {
                $file = $this->normalizeFile($file);
            }

            $images[] = [
                'file' => $file,
                'label' => trim((string) ($image['label'] ?? '')),
                'position' => (int) ($image['position'] ?? 0),
                'disabled' => !empty($image['disabled']) ? 1 : 0,
                'media_type' => 'image',
            ];
        }

        if (!$images) {
            return null;
        }

        usort(
            $images,
            static fn(array $left, array $right): int => ($left['position'] <=> $right['position'])
        );

        foreach ($images as $index => &$image) {
            $image['position'] = $index + 1;
        }
        unset($image);

        return $this->json->serialize(['images' => $images]);
    }

    /**
     * Normalize decoded value to the expected image collection structure.
     *
     * @param array<mixed> $value
     * @return array<string, array<int, array<string, int|string>>>
     */
    private function normalizeDecodedValue(array $value): array
    {
        $images = $value['images'] ?? $value;
        if (!is_array($images)) {
            return ['images' => []];
        }

        $normalized = [];
        foreach ($images as $image) {
            if (!is_array($image)) {
                continue;
            }

            $file = trim((string) ($image['file'] ?? ''));
            if ($file === '') {
                continue;
            }

            $normalized[] = [
                'file' => $file,
                'label' => trim((string) ($image['label'] ?? '')),
                'position' => (int) ($image['position'] ?? 0),
                'disabled' => !empty($image['disabled']) ? 1 : 0,
                'media_type' => 'image',
                'removed' => !empty($image['removed']) ? 1 : 0,
            ];
        }

        usort(
            $normalized,
            static fn(array $left, array $right): int => ($left['position'] <=> $right['position'])
        );

        return ['images' => $normalized];
    }

    /**
     * Check whether the provided file points to Magento tmp media.
     *
     * @param string $file
     * @return bool
     */
    private function isTemporaryFile(string $file): bool
    {
        return str_ends_with($file, '.tmp');
    }

    /**
     * Normalize file separator and trim leading slash.
     *
     * @param string $file
     * @return string
     */
    private function normalizeFile(string $file): string
    {
        return ltrim(str_replace('\\', '/', $file), '/');
    }

    /**
     * Move image from temporary media directory to permanent product media path.
     *
     * @param string $file
     * @return string
     * @throws FileSystemException
     */
    private function moveImageFromTmp(string $file): string
    {
        $file = $this->getFilenameFromTmp($this->getSafeFilename($file));
        $destinationFile = $this->getUniqueFileName($file);

        if ($this->fileStorageDb->checkDbUsage()) {
            $this->fileStorageDb->renameFile(
                $this->mediaConfig->getTmpMediaShortUrl($file),
                $this->mediaConfig->getMediaShortUrl($destinationFile)
            );

            $this->mediaDirectory->delete($this->mediaConfig->getTmpMediaPath($file));
            $this->mediaDirectory->delete($this->mediaConfig->getMediaPath($destinationFile));
        } else {
            $this->mediaDirectory->renameFile(
                $this->mediaConfig->getTmpMediaPath($file),
                $this->mediaConfig->getMediaPath($destinationFile)
            );
        }

        return $this->normalizeFile($destinationFile);
    }

    /**
     * Return a filesystem-safe filename from posted media path.
     *
     * @param string $file
     * @return string
     */
    private function getSafeFilename(string $file): string
    {
        $file = DIRECTORY_SEPARATOR . ltrim($file, DIRECTORY_SEPARATOR);

        return $this->mediaDirectory->getDriver()->getRealPathSafety($file);
    }

    /**
     * Return permanent filename by trimming Magento tmp suffix.
     *
     * @param string $file
     * @return string
     */
    private function getFilenameFromTmp(string $file): string
    {
        return str_ends_with($file, '.tmp') ? substr($file, 0, -4) : $file;
    }

    /**
     * Return unique file name for permanent media storage.
     *
     * @param string $file
     * @return string
     */
    private function getUniqueFileName(string $file): string
    {
        if ($this->fileStorageDb->checkDbUsage()) {
            return $this->fileStorageDb->getUniqueFilename(
                $this->mediaConfig->getBaseMediaUrlAddition(),
                $file
            );
        }

        $destinationFile = $this->mediaDirectory->getAbsolutePath($this->mediaConfig->getMediaPath($file));
        $fileName = dirname($file) . '/' . Uploader::getNewFileName($destinationFile);

        return $this->normalizeFile($fileName);
    }
}
