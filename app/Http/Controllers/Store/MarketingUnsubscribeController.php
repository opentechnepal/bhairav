<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\MarketingContact;
use App\Support\ShopContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketingUnsubscribeController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $contact = $this->findContact($token);

        return view('store.marketing.unsubscribe', [
            'contact' => $contact,
            'confirmed' => false,
        ]);
    }

    public function confirm(Request $request, string $token): View
    {
        $contact = $this->findContact($token);
        $contact->unsubscribe();

        return view('store.marketing.unsubscribe', [
            'contact' => $contact,
            'confirmed' => true,
        ]);
    }

    protected function findContact(string $token): MarketingContact
    {
        return MarketingContact::query()
            ->where('shop_id', app(ShopContext::class)->id())
            ->where('unsubscribe_token', $token)
            ->firstOrFail();
    }
}
