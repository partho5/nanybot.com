<?php

namespace Database\Factories;

use App\Models\DocCategory;
use App\Models\DocProduct;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DocCategory>
 */
class DocCategoryFactory extends Factory
{
    protected $model = DocCategory::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        $name = Str::title(fake()->unique()->words(2, true));

        return [
            'doc_product_id' => DocProduct::factory(),
            'name' => $name,
            'slug' => Str::slug($name),
            'description' => fake()->sentence(),
            'position' => 0,
        ];
    }
}
