<?php

namespace App\Http\Requests;

class StorePenangananKasusRequest extends PenangananKasusRequest
{
    protected function aturanUnikLaporan(): mixed
    {
        return 'unique:penanganan_kasus,laporan_id';
    }

    protected function pesanUnikLaporan(): string
    {
        return 'Laporan kasus ini sudah memiliki penugasan penanganan aktif.';
    }
}
