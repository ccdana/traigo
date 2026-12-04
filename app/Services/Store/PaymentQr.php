<?php

namespace App\Services\Store;

use App\Models\User;
use App\Services\Media\ImageStorage;
use Illuminate\Http\Request;

final class PaymentQr
{
    public function __construct(private readonly ImageStorage $storage, private readonly SettingsEditor $settings) {}

    public function upload(Request $request): void
    {
        $request->validate(
            ['qr' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']],
            [],
            ['qr' => 'la imagen del QR'],
        );

        // Se conserva cada imagen publicada para el historial.
        $url = $this->storage->store($request->file('qr'), 'qr', 'qr-cobros-traigo')['url'];
        $this->settings->save($request->user(), ['payment_qr_url' => $url]);
    }

    public function remove(User $actor): void
    {
        $this->settings->save($actor, ['payment_qr_url' => null]);
    }
}
