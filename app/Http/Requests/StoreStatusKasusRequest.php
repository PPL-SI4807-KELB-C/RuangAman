<?php

namespace App\Http\Requests;

class StoreStatusKasusRequest extends StatusKasusRequest
{
    protected function aturanUnikNama(): mixed
    {
        return 'unique:status_kasus,nama_status';
    }
}
