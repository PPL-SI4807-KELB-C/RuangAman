<?php

namespace Database\Factories;

use App\Models\Artikel;
use App\Models\FeedbackArtikel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeedbackArtikel>
 */
class FeedbackArtikelFactory extends Factory
{
    protected $model = FeedbackArtikel::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'artikel_id' => Artikel::factory()->published(),
            'user_id' => User::factory(),
            'isi_feedback' => fake()->paragraph(2),
            'status_moderasi' => FeedbackArtikel::STATUS_PENDING,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_moderasi' => FeedbackArtikel::STATUS_PENDING,
        ]);
    }

    public function disetujui(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_moderasi' => FeedbackArtikel::STATUS_DISETUJUI,
        ]);
    }

    public function ditolak(): static
    {
        return $this->state(fn (array $attributes) => [
            'status_moderasi' => FeedbackArtikel::STATUS_DITOLAK,
        ]);
    }

    public function untukArtikel(Artikel $artikel): static
    {
        return $this->state(fn (array $attributes) => [
            'artikel_id' => $artikel->artikel_id,
        ]);
    }

    public function olehUser(User $user): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => $user->user_id,
        ]);
    }
}
