<?php

/**
 * La web: la tienda pública y el panel de inventario del equipo, bajo
 * `/equipo`. La API de la app está en `routes/api.php`.
 */

use App\Http\Controllers\Staff\AuthorizationController;
use App\Http\Controllers\Staff\DashboardController;
use App\Http\Controllers\Store\DeliverySearchController;
use App\Http\Controllers\Staff\InventoryController;
use App\Http\Controllers\Staff\LoginController;
use App\Http\Controllers\Staff\ProductController as StaffProductController;
use App\Http\Controllers\Staff\ProductImageController;
use App\Http\Controllers\Staff\PromotionController;
use App\Http\Controllers\Staff\QuoteController;
use App\Http\Controllers\Staff\SettingsController;
use App\Http\Controllers\Store\Account\PasswordResetController;
use App\Http\Controllers\Store\Account\ProfileController;
use App\Http\Controllers\Store\Account\RegisterController;
use App\Http\Controllers\Store\Account\SessionController;
use App\Http\Controllers\Store\BagController;
use App\Http\Controllers\Store\CatalogController;
use App\Http\Controllers\Store\CategoryController;
use App\Http\Controllers\Store\CheckoutController;
use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\OrderController;
use App\Http\Controllers\Store\PaymentQrController;
use App\Http\Controllers\Store\ProductController;
use App\Http\Controllers\Store\WholesaleController;
use App\Services\Store\StoreSettings;
use App\Support\RecordIds;
use Illuminate\Support\Facades\Route;

Route::name('store.')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('catalogo', CatalogController::class)->middleware('throttle:catalog')->name('catalog');
    Route::get('categoria/{slug}', CategoryController::class)->name('category');
    Route::get('producto/{slug}', ProductController::class)->name('product');
    Route::get('qr-de-pago/{filename}', PaymentQrController::class)
        ->where('filename', StoreSettings::PAYMENT_QR_FILENAME)->name('payment-qr');

    Route::middleware('guest:customer')->group(function () {
        Route::controller(RegisterController::class)->prefix('registro')->name('register.')->group(function () {
            Route::get('', 'create')->name('create');
            Route::post('', 'store')->middleware('throttle:customer-register')->block()->name('store');
            Route::get('verificar', 'verification')->name('verification');
            Route::post('verificar', 'verify')->middleware('throttle:customer-registration-verify')->block()->name('verify');
            Route::post('reenviar', 'resend')->middleware('throttle:customer-register')->block()->name('resend');
        });

        Route::get('ingresar', [SessionController::class, 'create'])->name('login');
        Route::post('ingresar', [SessionController::class, 'store'])->middleware('throttle:customer-login')->name('login.store');

        Route::controller(PasswordResetController::class)->name('password.')->group(function () {
            Route::get('olvide-mi-clave', 'request')->name('request');
            Route::post('olvide-mi-clave', 'email')->middleware('throttle:password-link')->name('email');
            Route::get('restablecer-clave/{token}', 'edit')->name('reset');
            Route::post('restablecer-clave', 'update')->middleware('throttle:password-change')->name('update');
        });
    });

    Route::controller(WholesaleController::class)->prefix('por-mayor')->name('wholesale.')->group(function () {
        Route::get('', 'show')->name('show');
        Route::post('cotizacion', 'quote')->middleware('throttle:quote')->name('quote');
    });

    // Comprar y ver pedidos pide cuenta. «auth.session» cierra las demás
    // sesiones al cambiar la contraseña, y «actor» anota quién hace el cambio.
    Route::middleware(['auth:customer', 'customer.account', 'auth.session', 'actor'])->group(function () {
        Route::get('delivery/buscar', DeliverySearchController::class)->middleware('throttle:20,1')->name('delivery.search');
        Route::controller(CheckoutController::class)->prefix('pago')->name('checkout.')->group(function () {
            Route::get('', 'create')->name('create');
            Route::post('', 'store')->middleware('throttle:checkout')->name('store');
        });

        Route::controller(OrderController::class)->group(function () {
            Route::get('mis-pedidos', 'index')->name('order.index');
            Route::get('pedido/{token}', 'show')->name('order.show')->where('token', '[a-f0-9]{32}');
            Route::post('pedido/{token}/comprobante', 'proof')->middleware('throttle:proof')
                ->name('order.proof')->where('token', '[a-f0-9]{32}');
        });

        Route::controller(ProfileController::class)->prefix('mi-cuenta')->name('account.')->group(function () {
            Route::get('', 'edit')->name('edit');
            Route::patch('', 'update')->name('update');
            Route::put('clave', 'password')->middleware('throttle:password-change')->name('password');
        });

        Route::post('salir', [SessionController::class, 'destroy'])->name('logout');
    });

    Route::redirect('bolsa', '/carrito', 301);
    Route::controller(BagController::class)->prefix('carrito')->name('bag.')->group(function () {
        Route::get('', 'show')->middleware(['auth:customer', 'customer.account', 'auth.session'])->name('show');
        Route::post('', 'store')->name('store');
        Route::patch('{product}', 'update')->name('update')->where('product', RecordIds::ROUTE);
        Route::delete('{product}', 'destroy')->name('destroy')->where('product', RecordIds::ROUTE);
    });
});

Route::prefix('equipo')->name('staff.')->group(function () {
    Route::controller(LoginController::class)->group(function () {
        Route::get('ingresar', 'create')->name('login');
    });
    Route::redirect('verificar', '/equipo/ingresar');

    // «actor» le dice a la base quién hace cada cambio, para el historial.
    Route::middleware(['auth:web', 'staff.web', 'actor'])->group(function () {
        Route::post('salir', [LoginController::class, 'destroy'])->name('logout');
        Route::redirect('', '/equipo/estadisticas');
        Route::get('estadisticas', DashboardController::class)->name('dashboard');

        // Mantiene los permisos de cada operación del catálogo.
        Route::middleware('role:control,management')->group(function () {
            Route::controller(StaffProductController::class)->prefix('productos')->name('products.')->group(function () {
                Route::get('', 'index')->name('index');
                Route::get('nuevo', 'create')->name('create');
                Route::post('', 'store')->name('store');
                Route::get('{product}', 'edit')->name('edit')->where('product', RecordIds::ROUTE);
                Route::patch('{product}', 'update')->name('update')->where('product', RecordIds::ROUTE);
                Route::patch('{product}/venta', 'sale')->name('sale')->where('product', RecordIds::ROUTE);
                Route::post('{product}/precios', 'proposePrice')->name('prices')->middleware('role:control')->where('product', RecordIds::ROUTE);
            });

            Route::controller(ProductImageController::class)->prefix('productos/{product}/fotos')->name('products.images.')
                ->where(['product' => RecordIds::ROUTE, 'image' => RecordIds::ROUTE])->group(function () {
                    Route::post('', 'store')->name('store');
                    Route::patch('{image}', 'main')->name('main');
                    Route::delete('{image}', 'destroy')->name('destroy');
                });

            Route::controller(PromotionController::class)->prefix('ofertas')->name('promotions.')->group(function () {
                Route::get('', 'index')->name('index');
                Route::patch('{promotion}/retirar', 'withdraw')->name('withdraw')->where('promotion', RecordIds::ROUTE);
                Route::middleware('role:control')->group(function () {
                    Route::get('nueva', 'create')->name('create');
                    Route::post('', 'store')->name('store');
                });
            });

            Route::controller(SettingsController::class)->prefix('configuracion')->name('settings.')->group(function () {
                Route::get('', 'edit')->name('edit');
                Route::patch('', 'update')->name('update');
                Route::post('qr', 'paymentQr')->name('qr');
                Route::delete('qr', 'removePaymentQr')->name('qr.destroy');
            });
        });

        Route::middleware('role:management')->controller(AuthorizationController::class)
            ->prefix('autorizaciones')->name('authorizations.')->group(function () {
                $where = ['type' => AuthorizationController::TYPES, 'id' => RecordIds::ROUTE];

                Route::get('', 'index')->name('index');
                Route::get('{type}/{id}', 'show')->name('show')->where($where);
                Route::post('{type}/{id}/autorizar', 'approve')->name('approve')->where($where);
                Route::post('{type}/{id}/devolver', 'sendBack')->name('return')->where($where);
            });

        Route::controller(QuoteController::class)->prefix('cotizaciones')->name('quotes.')->group(function () {
            Route::get('', 'index')->name('index');
            Route::patch('{quote}', 'update')->name('update')->where('quote', RecordIds::ROUTE);
        });

        Route::controller(InventoryController::class)->prefix('inventario')->name('inventory.')->group(function () {
            Route::get('', 'index')->name('index');
            Route::get('{product}', 'show')->name('show')->where('product', RecordIds::ROUTE);
            Route::post('{product}/movimientos', 'storeMovement')->name('movements.store')->where('product', RecordIds::ROUTE);
        });
    });
});
