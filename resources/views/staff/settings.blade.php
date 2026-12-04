<x-layouts.staff title="Configuración">
    <h1 class="text-3xl">Configuración de la tienda</h1>
    <p class="mt-1 text-sm text-muted">Lo que dejes vacío no se muestra en la tienda. Cada cambio queda en el historial.</p>
    <x-flash class="mt-4" />

    <div class="mt-4 grid items-start gap-5 lg:grid-cols-2">
        <form method="POST" action="{{ route('staff.settings.update') }}" class="space-y-4 bg-surface p-5">
            @csrf @method('PATCH')
            <h2 class="text-xl">Datos de la tienda</h2>
            <x-phone-field name="store_whatsapp" label="WhatsApp de la tienda" :value="$values['store_whatsapp'] ?? null" />
            <x-field name="store_tiktok" label="Usuario de TikTok" :value="$values['store_tiktok'] ?? null" />
            <x-field name="pickup_address" label="Dirección del punto de recojo" :value="$values['pickup_address'] ?? null" />
            <x-field name="delivery_fee_note" label="Costo del delivery (texto)" :value="$values['delivery_fee_note'] ?? null" />
            <x-field name="christmas_order_deadline" label="Último día para pedir antes de Nochebuena" type="date" :value="$values['christmas_order_deadline'] ?? null" />
            <x-field name="order_reservation_hours" label="Horas de reserva de un pedido web" type="number" min="1" max="48" required :value="$values['order_reservation_hours'] ?? 2" />
            <button type="submit" class="btn-primary">Guardar</button>
        </form>

        <section class="space-y-4 bg-surface p-5" aria-labelledby="qr">
            <h2 id="qr" class="text-xl">QR de pago</h2>
            <p class="text-sm text-muted">Sin QR, la tienda no recibe pedidos en línea.</p>

            @unless ($qrUrl)
                <p class="bg-warn-soft p-3 text-sm text-warn">Todavía no hay un QR cargado.</p>
            @endunless

            @if (auth()->user()->role->canAuthorize())
                <form method="POST" action="{{ route('staff.settings.qr') }}" enctype="multipart/form-data" data-once>
                    @csrf
                    <x-upload id="qr-file" name="qr" variant="qr" :max-kb="2048" :current="$qrUrl" label="Imagen del QR de pago"
                              :title="$qrUrl ? 'Cambiar el QR' : 'Sube el QR de pago'" hint="Arrastra la imagen del banco aquí">
                        <button type="submit" class="btn-primary">{{ $qrUrl ? 'Publicar QR nuevo' : 'Publicar QR' }}</button>
                    </x-upload>
                </form>
                @if ($qrUrl)
                    <form method="POST" action="{{ route('staff.settings.qr.destroy') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="cursor-pointer text-sm text-danger underline">Quitar el QR y pausar los pedidos en línea</button>
                    </form>
                @endif
            @else
                @if ($qrUrl)<img src="{{ $qrUrl }}" alt="QR de pago publicado" class="max-h-72 w-auto border border-line bg-white p-2">@endif
                <p class="text-sm text-muted">Solo Dirección puede cambiar el QR: define a qué cuenta llega el dinero.</p>
            @endif
        </section>
    </div>
</x-layouts.staff>
