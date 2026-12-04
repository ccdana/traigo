<?php

namespace Tests\Feature\Api;

use App\Services\Store\StoreSettings;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;

class StorePaymentQrTest extends ControlTestCase
{
    private const QR = '/api/v1/control/store/payment-qr';

    #[Test]
    public function ambas_cuentas_pueden_activar_reemplazar_y_retirar_el_qr_publico(): void
    {
        config(['services.cloudinary.url' => null]);
        Storage::fake('public');

        $this->api('JIM-01')->post(self::QR, ['qr' => UploadedFile::fake()->create('qr.txt', 1)])
            ->assertUnprocessable()->assertJsonValidationErrors('qr');
        $first = $this->api('JIM-01')->post(self::QR, ['qr' => UploadedFile::fake()->image('qr.png')])
            ->assertOk()->json('data.payment_qr_url');
        $this->assertMatchesRegularExpression('~/qr-de-pago/qr-cobros-traigo-\d{8}-\d{6}-[a-f0-9]{12}\.webp$~', $first);
        $this->get(parse_url($first, PHP_URL_PATH))->assertOk();
        $this->assertTrue(app(StoreSettings::class)->onlinePaymentEnabled());
        $this->api('DIR-08')->getJson(self::QR)->assertOk()->assertJsonPath('data.payment_qr_url', $first);

        $second = $this->api('DIR-08')->post(self::QR, ['qr' => UploadedFile::fake()->image('nuevo.png')])
            ->assertOk()->json('data.payment_qr_url');
        $this->assertNotSame($first, $second);
        $this->api('ALI-04')->getJson('/api/v1/orders/payment-options')->assertJsonPath('data.payment_qr_url', $second);
        $this->api('DIR-08')->deleteJson(self::QR)->assertOk()->assertJsonPath('data.payment_qr_url', null);
        $this->assertFalse(app(StoreSettings::class)->onlinePaymentEnabled());
        $this->api('ALI-04')->getJson('/api/v1/orders/payment-options')->assertJsonPath('data.payment_qr_url', null);

        foreach (['JIM-01', 'DIR-08'] as $code) {
            $this->assertDatabaseHas('audit_logs', [
                'entity_type' => 'settings',
                'entity_id' => 'payment_qr_url',
                'actor_id' => $this->member($code)->getKey(),
            ]);
        }
    }

    #[Test]
    public function una_cuenta_de_ventas_no_puede_cambiar_el_qr(): void
    {
        $this->api('ALI-04')->getJson(self::QR)->assertForbidden();
        $this->api('ALI-04')->postJson(self::QR)->assertForbidden();
        $this->api('ALI-04')->deleteJson(self::QR)->assertForbidden();
    }
}
