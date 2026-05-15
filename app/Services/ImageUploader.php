<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Encoders\PngEncoder;
use Intervention\Image\Encoders\WebpEncoder;
use Exception;

class ImageUploader
{
    protected ImageManager $manager;

    public function __construct()
    {
        // ✅ DRIVER CORRECTO PARA v3
        $this->manager = new ImageManager(new Driver());
    }

    public function saveBase64Image(string $base64Image, string $folder = 'logos'): string
    {
        if (!preg_match('/^data:image\/(\w+);base64,/', $base64Image, $type)) {
            throw new Exception('Formato de imagen inválido');
        }

        $imageType = strtolower($type[1]);

        if (!in_array($imageType, ['jpg', 'jpeg', 'png', 'webp'])) {
            throw new Exception('Tipo de imagen no permitido');
        }

        $imageData = base64_decode(
            substr($base64Image, strpos($base64Image, ',') + 1)
        );

        if ($imageData === false) {
            throw new Exception('Error al decodificar imagen');
        }

        $fileName = uniqid('logo_') . '.' . $imageType;
        $path = "{$folder}/{$fileName}";

        $image = $this->manager->read($imageData);

        $image->scale(width: 500);

        $encoder = match ($imageType) {
            'png' => new PngEncoder(),
            'webp' => new WebpEncoder(quality: 80),
            default => new JpegEncoder(quality: 80),
        };

        $encoded = $image->encode($encoder);

        Storage::disk('public')->put($path, (string) $encoded);

        return $path;
    }
}