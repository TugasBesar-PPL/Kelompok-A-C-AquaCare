<?php

namespace App\Http\Requests;

class UpdateWaterPointRequest extends BaseWaterPointRequest
{
    protected function validationFailureMessage(): string
    {
        return 'Validasi pembaruan titik air gagal.';
    }
}
