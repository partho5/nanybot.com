<?php

namespace Database\Factories;

use App\Models\DocProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocProduct>
 */
class DocProductFactory extends Factory
{
    protected $model = DocProduct::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'intro' => fake()->sentence(12),
            'version' => null,
            'website_url' => null,
            'application_category' => null,
            'operating_system' => null,
            'is_visible' => false,
            'position' => 0,
        ];
    }

    public function visible(): static
    {
        return $this->state(fn () => ['is_visible' => true]);
    }
}
