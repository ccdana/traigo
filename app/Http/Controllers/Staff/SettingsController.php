<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Services\Store\PaymentQr;
use App\Services\Store\SettingsEditor;
use App\Services\Store\StoreSettings;
use App\Support\WebPhone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Los datos de la tienda. El QR de pago solo lo cambia Dirección. */
class SettingsController extends Controller
{
    public function __construct(private readonly SettingsEditor $settings) {}

    public function edit(StoreSettings $store): View
    {
        return view('staff.settings', [
            'values' => $this->settings->all(),
            'qrUrl' => $store->paymentQrUrl(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'store_whatsapp' => ['bail', 'nullable', 'string', 'max:20', WebPhone::validateFor(
                $request->input('store_whatsapp_country'), '/^\+?[\d\s\-]{7,20}$/', 'Escribe el WhatsApp con su código de país, por ejemplo +591 70000000.',
            )],
            'store_tiktok' => ['nullable', 'string', 'max:40'],
            'pickup_address' => ['nullable', 'string', 'max:200'],
            'delivery_fee_note' => ['nullable', 'string', 'max:120'],
            'christmas_order_deadline' => ['nullable', 'date_format:Y-m-d'],
            'order_reservation_hours' => ['required', 'integer', 'between:1,48'],
        ], [], [
            'order_reservation_hours' => 'las horas de reserva',
            'christmas_order_deadline' => 'el último día para pedir',
        ]);

        if (isset($data['store_whatsapp'])) {
            $data['store_whatsapp'] = WebPhone::format($data['store_whatsapp'], $request->input('store_whatsapp_country'));
        }

        $this->settings->save($request->user(), [
            ...$data,
            'order_reservation_hours' => (int) $data['order_reservation_hours'],
        ]);

        return back()->with('status', 'Configuración guardada.');
    }

    /**
     * Quien cambie el QR redirige el dinero: requiere el rol de Dirección y queda en el historial.
     */
    public function paymentQr(Request $request, PaymentQr $qr): RedirectResponse
    {
        abort_unless($request->user()->role->canAuthorize(), 403);

        $qr->upload($request);

        return back()->with('status', 'QR actualizado. Pruébalo escaneándolo antes de recibir pedidos.');
    }

    public function removePaymentQr(Request $request, PaymentQr $qr): RedirectResponse
    {
        abort_unless($request->user()->role->canAuthorize(), 403);

        $qr->remove($request->user());

        return back()->with('status', 'QR quitado: la tienda dejó de recibir pedidos en línea.');
    }
}
