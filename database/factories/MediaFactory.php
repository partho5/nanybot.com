<?php

namespace Database\Factories;

use App\Models\Media;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Media> */
class MediaFactory extends Factory
{
    public function definition(): array
    {
        $cloud = config('services.cloudinary.cloud_name') ?: 'testcloud';
        $id = 'nanybot/'.fake()->unique()->slug(2);

        return [
            'public_id' => $id,
            'resource_type' => 'image',
            'url' => "https://res.cloudinary.com/{$cloud}/image/upload/v1700000000/{$id}.jpg",
            'format' => 'jpg',
            'original_filename' => basename($id),
            'bytes' => 120_000,
            'width' => 1600,
            'height' => 900,
            'alt' => null,
            'uploaded_by' => User::factory(),
        ];
    }

    public function document(string $format = 'docx'): static
    {
        return $this->state(function (array $attrs) use ($format) {
            $cloud = config('services.cloudinary.cloud_name') ?: 'testcloud';
            $id = $attrs['public_id'].'.'.$format;

            return [
                'public_id' => $id,
                'resource_type' => 'raw',
                'url' => "https://res.cloudinary.com/{$cloud}/raw/upload/v1700000000/{$id}",
                'format' => $format,
                'width' => null,
                'height' => null,
            ];
        });
    }
}
