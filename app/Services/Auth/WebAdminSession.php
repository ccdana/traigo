<?php

namespace App\Services\Auth;

use App\Support\WebAdminAccess;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Auth;
use SensitiveParameter;

final class WebAdminSession
{
    public function __construct(private readonly PinLogin $pinLogin) {}

    public function start(Session $session, #[SensitiveParameter] string $pin): void
    {
        $user = $this->pinLogin->check(config('traigo.web.admin_code'), $pin);
        abort_unless(WebAdminAccess::allows($user), 403);

        Auth::guard('web')->login($user);
        $session->regenerate();
        $session->forget('url.intended');
        $user->update(['last_login_at' => now()]);
    }
}
