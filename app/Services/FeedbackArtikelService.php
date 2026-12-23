<?php

namespace App\Services;

use App\Models\Artikel;
use App\Models\FeedbackArtikel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FeedbackArtikelService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function buat(Artikel $artikel, User $user, array $data): FeedbackArtikel
    {
        $data['artikel_id'] = $artikel->artikel_id;
        $data['user_id'] = $user->user_id;
        $data['status_moderasi'] = FeedbackArtikel::STATUS_PENDING;

        return FeedbackArtikel::query()->create($data);
    }

    /**
     * Perubahan isi oleh Pelapor selalu memerlukan moderasi ulang.
     *
     * @param  array<string, mixed>  $data
     */
    public function perbarui(FeedbackArtikel $feedback, array $data): FeedbackArtikel
    {
        $data['status_moderasi'] = FeedbackArtikel::STATUS_PENDING;

        $feedback->update($data);

        return $feedback->refresh();
    }

    public function moderasi(FeedbackArtikel $feedback, string $status): FeedbackArtikel
    {
        $feedback->update(['status_moderasi' => $status]);

        return $feedback->refresh();
    }

    /**
     * Memperbarui status moderasi beberapa feedback sekaligus.
     *
     * @param  list<int>  $feedbackIds
     */
    public function moderasiMassal(array $feedbackIds, string $status): int
    {
        return DB::transaction(function () use ($feedbackIds, $status): int {
            return FeedbackArtikel::query()
                ->whereIn('feedback_id', $feedbackIds)
                ->update([
                    'status_moderasi' => $status,
                    'updated_at' => now(),
                ]);
        });
    }

    /**
     * Menghapus beberapa feedback sekaligus secara permanen.
     *
     * @param  list<int>  $feedbackIds
     */
    public function hapusMassal(array $feedbackIds): int
    {
        return DB::transaction(function () use ($feedbackIds): int {
            return FeedbackArtikel::query()
                ->whereIn('feedback_id', $feedbackIds)
                ->delete();
        });
    }
}
