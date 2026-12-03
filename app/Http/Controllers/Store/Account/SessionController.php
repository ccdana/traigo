<?php

namespace App\Http\Controllers\Store\Account;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Services\Auth\WebAdminSession;
use App\Services\Store\CustomerAccounts;
use App\Support\WebAdminAccess;
use App\Support\WebEmail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Entrada común de la tienda web. Cada cuenta conserva su sesión. */
class SessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (WebAdminAccess::allows(Auth::guard('web')->user())) {
            return to_route('staff.dashboard');
        }

        return view('store.account.login');
    }

    public function store(Request $request, CustomerAccounts $accounts, WebAdminSession $admin): RedirectResponse
    {
        $field = $request->has('email') && ! $request->has('login') ? 'email' : 'login';
        $isDirection = WebAdminAccess::matchesLogin($request->input($field));
        $formatError = $field === 'email' ? WebEmail::MESSAGE : 'Escribe un correo válido o tu usuario de Dirección.';

        $data = $request->validate(
            [
                $field => $isDirection ? ['required', 'string', 'max:150'] : WebEmail::rules(),
                'password' => ['required', 'string', 'max:'.($isDirection ? 12 : 200)],
            ],
            ["{$field}.email" => $formatError, "{$field}.regex" => $formatError],
            [$field => 'tu correo o usuario', 'password' => 'la contraseña'],
        );

        if ($isDirection) {
            try {
                $admin->start($request->session(), $data['password']);
            } catch (ApiException $exception) {
                $message = $exception->getStatusCode() === 429 ? $exception->getMessage() : 'Correo, usuario o contraseña incorrectos.';

                return back()->withInput($request->only($field))->withErrors([$field => $message]);
            }

            return to_route('staff.dashboard');
        }

        $credentials = [...CustomerAccounts::credentials($data[$field]), 'password' => $data['password']];

        if (! Auth::guard('customer')->attempt($credentials, $request->boolean('remember'))) {
            // El mismo mensaje exista o no la cuenta.
            $message = $field === 'email' ? 'Correo o contraseña incorrectos.' : 'Correo, usuario o contraseña incorrectos.';

            return back()->withInput($request->only($field))->withErrors([$field => $message]);
        }

        $accounts->startSession($request->session());

        return redirect()->intended(route('store.home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('customer')->logout();
        // En una computadora compartida no queda ni el carrito.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('store.home');
    }
}
