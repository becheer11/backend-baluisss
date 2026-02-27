<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\SluggerInterface;

class FileUploadService
{
    public function __construct(
        private string $uploadDir,
        private string $appUrl,
        private SluggerInterface $slugger
    ) {}

    /**
     * @param UploadedFile[] $files
     * @return string[]
     */
    public function uploadMultiple(array $files): array
    {
        $urls = [];
        $targetDir = rtrim($this->uploadDir, '/') . '/rdv';

        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        foreach ($files as $file) {
            $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $this->slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

            $file->move($targetDir, $newFilename);

            $urls[] = rtrim($this->appUrl, '/') . '/uploads/rdv/' . $newFilename;
        }

        return $urls;
    }

    /**
     * @param UploadedFile[] $files
     */
    public function validateFiles(array $files): void
    {
        if (count($files) > 5) {
            throw new \InvalidArgumentException("Maximum 5 files allowed.");
        }

        foreach ($files as $file) {
            if ($file->getSize() > 5 * 1024 * 1024) {
                throw new \InvalidArgumentException("File size exceeds 5MB limit.");
            }

            $mimeType = $file->getMimeType();
            if (!str_starts_with($mimeType, 'image/')) {
                throw new \InvalidArgumentException("Only image files are allowed.");
            }
        }
    }
}
