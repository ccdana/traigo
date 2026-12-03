<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Support\WebAdminAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Redirige el ingreso anterior del panel y cierra la sesión de Dirección. */
class LoginController extends Controller
{
    public function create(): RedirectResponse
    {
        return WebAdminAccess::allows(Auth::guard('web')->user()) ? to_route('staff.dashboard') : to_route('store.login');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('store.login');
    }
}
