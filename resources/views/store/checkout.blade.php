@use('App\Support\Money')
@use('Illuminate\Support\Str')

<x-layouts.store title="Confirma tu pedido">
    <div class="wrap py-6">
        <x-breadcrumb :trail="['Inicio' => route('store.home'), 'Carrito' => route('store.bag.show')]" current="Pago" />
        <h1 class="mt-3 text-4xl">Confirma tu pedido</h1>
        <x-flash class="mt-4" />

        <form method="POST" action="{{ route('store.checkout.store') }}" data-once class="checkout-layout mt-6 grid items-start gap-8 lg:grid-cols-[minmax(0,1fr)_22rem]">
            @csrf
            <input type="hidden" name="expected_total" value="{{ $expectedTotal }}">
            <input type="hidden" name="client_uuid" value="{{ old('client_uuid', (string) Str::uuid()) }}">

            <div class="space-y-8">
                <fieldset class="border-t-2 border-ink pt-3">
                    <legend class="contents"><h2 class="text-xl"><span class="font-mono text-xs text-accent">01</span> Tus datos</h2></legend>
                    <dl class="mt-4 grid gap-3 bg-soft p-4 text-sm sm:grid-cols-2">
                        <div><dt class="eyebrow">Nombre</dt><dd class="font-medium">{{ $account->name }} {{ $account->lastname }}</dd></div>
                        <div><dt class="eyebrow">WhatsApp</dt><dd class="font-medium">{{ $account->phone }}</dd></div>
                    </dl>
                    <a href="{{ route('store.account.edit') }}" class="mt-2 inline-block text-sm text-accent underline">Cambiar mis datos</a>
                </fieldset>

                <fieldset class="border-t-2 border-ink pt-3" data-delivery>
                    <legend class="contents"><h2 class="text-xl"><span class="font-mono text-xs text-accent">02</span> Entrega</h2></legend>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach (['pickup' => ['Recojo en el punto', 'Recoge tu pedido cuando esté listo.'], 'delivery' => ['Delivery', 'Indica tu dirección y el punto en el mapa.']] as $value => [$label, $description])
                            <label class="cursor-pointer">
                                <input type="radio" name="delivery_type" value="{{ $value }}" class="sr-only" aria-labelledby="delivery-{{ $value }}-label" aria-describedby="delivery-{{ $value }}-description" @checked(old('delivery_type', 'pickup') === $value)>
                                <span class="checkout-choice">
                                    <span class="checkout-choice-dot" aria-hidden="true"></span>
                                    <span>
                                        <strong class="block" id="delivery-{{ $value }}-label">{{ $label }}</strong>
                                        <span class="mt-1 block text-sm text-muted" id="delivery-{{ $value }}-description">{{ $description }}</span>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <div class="mt-4" data-delivery-address>
                        <x-store.delivery-map :last-location="$lastLocation" />
                        <label for="address" class="mt-4 block text-sm font-medium">Dirección de entrega</label>
                        <input id="address" name="address" value="{{ old('address', $lastAddress) }}" maxlength="300" autocomplete="street-address" placeholder="Calle, número y zona de la entrega" class="field mt-1" aria-describedby="address-map-hint @error('address') address-error @enderror" @error('address') aria-invalid="true" @enderror>
                        <p id="address-map-hint" class="mt-1 text-xs text-muted">Confirma la calle y el número de la puerta que marcaste en el mapa.</p>
                        @error('address')<p class="mt-1 text-sm text-danger" id="address-error">{{ $message }}</p>@enderror
                        <label for="reference" class="mt-4 block text-sm font-medium">Referencia para encontrar la puerta (opcional)</label>
                        <input id="reference" name="reference" value="{{ old('reference', $lastLocation?->reference) }}" maxlength="300" placeholder="Color de la puerta, piso o un lugar cercano" class="field mt-1">
                        <p class="mt-2 text-xs text-muted">El delivery se coordina por WhatsApp. {{ $deliveryNote ? "Costo de envío: {$deliveryNote}." : 'El costo de envío se confirma aparte.' }}</p>
                    </div>
                </fieldset>

                <section class="border-t-2 border-ink pt-3">
                    <h2 class="text-xl"><span class="font-mono text-xs text-accent">03</span> Pago</h2>
                    <p class="chip-active mt-4 py-2.5 text-sm">QR bancario</p>
                    <p class="mt-3 text-sm text-muted">Al confirmar te mostramos el código. Pagas desde la app de tu banco y subes el comprobante para que lo confirmemos.</p>
                </section>
            </div>

            <aside class="checkout-summary bg-soft p-5" aria-labelledby="tu-pedido">
                <h2 id="tu-pedido" class="eyebrow text-accent">Tu pedido</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($lines as $line)
                        <li class="flex justify-between gap-3">
                            <span>{{ $line['product']->name }} × {{ $line['quantity'] }}</span>
                            <span class="font-mono font-semibold whitespace-nowrap">{{ Money::display($line['total_cents']) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3 text-muted"><dt>Envío</dt><dd class="font-mono">se coordina aparte</dd></div>
                    <div class="flex items-baseline justify-between gap-3 border-t-2 border-ink pt-3">
                        <dt class="font-display font-bold">Total</dt>
                        <dd class="font-display text-2xl font-bold">{{ Money::display($subtotal_cents) }}</dd>
                    </div>
                </dl>
                <button type="submit" class="checkout-submit btn-primary mt-4 w-full">
                    <span class="checkout-submit-ready">Confirmar pedido · {{ Money::display($subtotal_cents) }}</span>
                    <span class="checkout-submit-busy">Confirmando pedido…</span>
                </button>
                <p class="mt-3 text-xs text-muted">Reservamos tu pedido por {{ $hours }} horas. Si no pagas a tiempo, vence y el stock vuelve a la tienda.</p>
            </aside>
        </form>
    </div>
</x-layouts.store>
