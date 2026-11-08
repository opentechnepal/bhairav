<?php

namespace App\Http\Controllers\Store;

use App\Enums\MarketingContactSource;
use App\Http\Controllers\Controller;
use App\Models\MarketingContact;
use App\Support\EmailValidation;
use App\Support\ShopContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class NewsletterController extends Controller
{
    public function subscribe(Request $request, ShopContext $shopContext)
    {
        try {
            $validated = $request->validate([
                'email' => EmailValidation::rules(),
            ]);
        } catch (ValidationException $e) {
            if ($request->header('HX-Request')) {
                return response()->view('partials.toast-oob', [
                    'type' => 'error',
                    'message' => $e->validator->errors()->first('email'),
                ], 422);
            }

            throw $e;
        }

        $shop = $shopContext->get();
        $email = Str::lower(trim($validated['email']));

        $contact = MarketingContact::query()->firstOrNew([
            'shop_id' => $shop->id,
            'email' => $email,
        ]);

        if (! $contact->exists) {
            $contact->source = MarketingContactSource::Newsletter;
        }

        $contact->subscribed = true;
        $contact->unsubscribed_at = null;
        $contact->save();

        $message = 'Thanks for subscribing — watch your inbox for updates.';

        if ($request->header('HX-Request')) {
            return response()->view('partials.toast-oob', [
                'type' => 'success',
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
