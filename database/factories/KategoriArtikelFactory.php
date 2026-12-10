<?php

namespace Database\Factories;

use App\Models\KategoriArtikel;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<KategoriArtikel>
 */
class KategoriArtikelFactory extends Factory
{
    protected $model = KategoriArtikel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $topik = fake()->unique()->words(2, true);

        return [
            'nama_kategori' => Str::title($topik),
            'deskripsi' => fake()->sentence(10),
        ];
    }
}
