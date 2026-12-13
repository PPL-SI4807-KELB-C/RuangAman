<?php

namespace Database\Factories;

use App\Models\Artikel;
use App\Models\KategoriArtikel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Artikel>
 */
class ArtikelFactory extends Factory
{
    protected $model = Artikel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $judul = rtrim(fake()->unique()->sentence(6), '.');

        return [
            'kategori_id' => KategoriArtikel::factory(),
            'penulis_id' => User::factory(),
            'judul' => $judul,
            'slug' => Str::slug($judul).'-'.Str::lower(Str::random(6)),
            'isi' => implode("\n\n", fake()->paragraphs(3)),
            'status_publikasi' => Artikel::STATUS_PUBLISHED,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_publikasi' => Artikel::STATUS_PUBLISHED,
        ]);
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_publikasi' => Artikel::STATUS_DRAFT,
        ]);
    }

    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_publikasi' => Artikel::STATUS_ARCHIVED,
        ]);
    }

    public function untukKategori(KategoriArtikel $kategori): static
    {
        return $this->state(fn (array $attributes) => [
            'kategori_id' => $kategori->kategori_id,
        ]);
    }

    public function olehPenulis(User $penulis): static
    {
        return $this->state(fn (array $attributes) => [
            'penulis_id' => $penulis->user_id,
        ]);
    }
}
