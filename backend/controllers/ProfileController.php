<?php

declare(strict_types=1);

namespace TelMe\Controllers;

use TelMe\Helpers\Request;
use TelMe\Helpers\Response;
use TelMe\Services\ProfileService;

final class ProfileController
{
    private ProfileService $profile;

    public function __construct()
    {
        $this->profile = new ProfileService();
    }

    public function show(Request $request): void
    {
        $data = $this->profile->getProfile($request->userId());
        Response::success('Profil berhasil dimuat.', $data);
    }

    public function update(Request $request): void
    {
        $data = $this->profile->updateProfile($request->userId(), $request->body());
        Response::success('Profil berhasil diubah.', $data);
    }

    public function uploadPhoto(Request $request): void
    {
        $file = $request->file('foto') ?? $request->file('photo') ?? $request->file('file');
        $data = $this->profile->uploadPhoto($request->userId(), $file);
        Response::success('Foto profil berhasil diperbarui.', $data);
    }
}
