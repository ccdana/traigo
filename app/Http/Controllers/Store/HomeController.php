<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Services\Store\CatalogResults;
use App\Services\Store\GiftCalendar;
use App\Services\Store\StoreCatalog;
use App\Services\Store\StoreSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(
        Request $request,
        StoreCatalog $catalog,
        CatalogResults $results,
        GiftCalendar $calendar,
        StoreSettings $settings,
    ): View {
        return view('store.home', [
            ...$results->data($request),
            'doors' => $calendar->doors(),
            'categories' => $catalog->categories(),
            'wholesale' => $catalog->wholesaleByCategory(),
            'countdown' => $settings->countdown(),
        ]);
    }
}
