<?php

namespace App\Providers;

use App\Events\OrderPlaced;
use App\Events\OrderStatusUpdated;
use App\Helpers\MoneyHelper;
use App\Listeners\NotifyShopStaffOnOrderPlaced;
use App\Listeners\NotifyShopStaffOnOrderStatusUpdated;
use App\Listeners\SendOrderConfirmationEmail;
use App\Listeners\SendOrderPushNotification;
use App\Listeners\SendStatusPushNotification;
use App\Listeners\SendStatusUpdateEmail;
use App\Listeners\SendWelcomeNotification;
use App\Listeners\UpdateInventoryReport;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Shop;
use App\Models\ShopHeroSlide;
use App\Models\User;
use App\Observers\CategoryObserver;
use App\Observers\OrderObserver;
use App\Observers\ProductImageObserver;
use App\Observers\ProductObserver;
use App\Observers\ShopHeroSlideObserver;
use App\Observers\ShopObserver;
use App\Policies\OrderPolicy;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\SessionGuard;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Number;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Password::defaults(fn () => Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols());

        /** @var SessionGuard $webGuard */
        $webGuard = Auth::guard('web');
        $webGuard->setRememberDuration(60 * 24 * 7);

        $livewireTmp = storage_path('app/private/livewire-tmp');

        if (! is_dir($livewireTmp)) {
            mkdir($livewireTmp, 0755, true);
        }

        RateLimiter::for('api-auth', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('api-general', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(60)->by((string) $key);
        });

        RateLimiter::for('api-orders', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(10)->by('orders:'.(string) $key);
        });

        RateLimiter::for('web-login', function (Request $request) {
            if ($this->app->environment('local')) {
                return Limit::perMinute(60)->by($request->ip());
            }

            $email = (string) $request->input('email', '');

            return Limit::perMinutes(15, 5)->by(strtolower($email).'|'.$request->ip());
        });

        RateLimiter::for('web-register', function (Request $request) {
            if ($this->app->environment('local')) {
                return Limit::perMinute(60)->by($request->ip());
            }

            $email = strtolower((string) $request->input('email', ''));

            return [
                Limit::perMinutes(15, 5)->by('register-ip:'.$request->ip()),
                Limit::perMinutes(15, 3)->by('register-email:'.$email.'|'.$request->ip()),
            ];
        });

        RateLimiter::for('api-verify-email', function (Request $request) {
            $key = $request->user()?->getAuthIdentifier() ?? $request->ip();

            return Limit::perMinute(5)->by('verify-email:'.(string) $key);
        });

        Gate::policy(Order::class, OrderPolicy::class);

        Gate::before(function ($user, string $ability) {
            if (! $user instanceof User) {
                return null;
            }

            if ($user->isAdmin() || $user->hasRole('super_admin')) {
                return true;
            }

            return null;
        });

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        Order::observe(OrderObserver::class);
        Shop::observe(ShopObserver::class);
        Product::observe(ProductObserver::class);
        Category::observe(CategoryObserver::class);
        ShopHeroSlide::observe(ShopHeroSlideObserver::class);
        ProductImage::observe(ProductImageObserver::class);

        Event::listen(Registered::class, SendWelcomeNotification::class);

        Event::listen(OrderPlaced::class, SendOrderConfirmationEmail::class);
        Event::listen(OrderPlaced::class, NotifyShopStaffOnOrderPlaced::class);
        Event::listen(OrderPlaced::class, SendOrderPushNotification::class);
        Event::listen(OrderPlaced::class, UpdateInventoryReport::class);
        Event::listen(OrderStatusUpdated::class, SendStatusUpdateEmail::class);
        Event::listen(OrderStatusUpdated::class, NotifyShopStaffOnOrderStatusUpdated::class);
        Event::listen(OrderStatusUpdated::class, SendStatusPushNotification::class);

        ResetPassword::toMailUsing(function (object $notifiable, string $token): MailMessage {
            $url = url(route('password.reset', [
                'token' => $token,
                'email' => $notifiable->getEmailForPasswordReset(),
            ], false));

            return (new MailMessage)
                ->subject('Reset your password — '.config('app.name', 'Bhairav Pet Products'))
                ->view('mail.password-reset', [
                    'url' => $url,
                    'user' => $notifiable,
                    'count' => config('auth.passwords.'.config('auth.defaults.passwords').'.expire'),
                    'shopName' => config('app.name', 'Bhairav Pet Products'),
                    'primaryColor' => '#C8102E',
                ]);
        });

        Number::useCurrency(MoneyHelper::currency());

        Blade::directive('npr', function ($expression) {
            return "<?php echo \\App\\Helpers\\MoneyHelper::format($expression); ?>";
        });
    }
}
