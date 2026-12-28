<?php

namespace App\Http\Controllers\User\RencanaKerja;

use App\Http\Controllers\Controller;
use App\Http\Controllers\User\Concerns\UpdatesUserProfile;
use App\Support\UserRoleUiData;
use Illuminate\View\View;

class ProfileController extends Controller
{
    use UpdatesUserProfile;

    public function show(): View
    {
        return view('user.rencana-kerja.profile', UserRoleUiData::rencanaKerjaProfile());
    }
}
