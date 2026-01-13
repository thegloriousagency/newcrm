<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;

class ImageUploadService
{
    protected ImageManager $manager;

    public function __construct()
    {
        // Initialize ImageManager with GD driver (Intervention Image v3)
        $this->manager = new ImageManager(new Driver());
    }

    /**
     * Upload and process a logo image
     *
     * @param UploadedFile $file
     * @param string $type (client or project)
     * @param int $id
     * @return string Filename of uploaded logo
     */
    public function uploadLogo(UploadedFile $file, string $type, int $id): string
    {
        // Generate unique filename
        $filename = "{$type}-{$id}-" . time() . '.jpg';

        // Ensure directories exist
        $directory = "logos/{$type}s";
        $thumbDirectory = "{$directory}/thumbs";

        if (!Storage::disk('public')->exists($directory)) {
            Storage::disk('public')->makeDirectory($directory);
        }
        if (!Storage::disk('public')->exists($thumbDirectory)) {
            Storage::disk('public')->makeDirectory($thumbDirectory);
        }

        // Process main image (resize to max 500x500, maintain aspect ratio)
        $image = $this->manager->read($file->getRealPath());
        $image->scale(width: 500, height: 500);

        // Save main image as JPG with 85% quality
        $encodedImage = $image->toJpeg(quality: 85);
        Storage::disk('public')->put("{$directory}/{$filename}", $encodedImage);

        // Create and save thumbnail (100x100)
        $thumb = $this->manager->read($file->getRealPath());
        $thumb->scale(width: 100, height: 100);
        $encodedThumb = $thumb->toJpeg(quality: 85);
        Storage::disk('public')->put("{$thumbDirectory}/{$filename}", $encodedThumb);

        return $filename;
    }

    /**
     * Delete a logo and its thumbnail
     *
     * @param string $filename
     * @param string $type (client or project)
     * @return void
     */
    public function deleteLogo(string $filename, string $type): void
    {
        $directory = "logos/{$type}s";

        // Delete main image
        if (Storage::disk('public')->exists("{$directory}/{$filename}")) {
            Storage::disk('public')->delete("{$directory}/{$filename}");
        }

        // Delete thumbnail
        if (Storage::disk('public')->exists("{$directory}/thumbs/{$filename}")) {
            Storage::disk('public')->delete("{$directory}/thumbs/{$filename}");
        }
    }
}
