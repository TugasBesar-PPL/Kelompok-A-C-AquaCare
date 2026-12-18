<?php

namespace App\Http\Requests;

class UpdateAnnouncementRequest extends BaseAnnouncementRequest
{
    protected function validationFailureMessage(): string
    {
        return 'Validasi pembaruan pengumuman/edukasi gagal.';
    }
}
