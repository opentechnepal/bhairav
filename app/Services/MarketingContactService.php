<?php

namespace App\Services;

use App\Enums\MarketingContactSource;
use App\Models\MarketingContact;
use App\Models\Order;
use App\Support\ShopContext;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class MarketingContactService
{
    public function __construct(
        protected ShopContext $shopContext,
    ) {}

    public function syncFromOrder(Order $order): MarketingContact
    {
        $email = Str::lower(trim($order->customer_email));

        $contact = MarketingContact::query()->firstOrNew([
            'shop_id' => $order->shop_id,
            'email' => $email,
        ]);

        if (! $contact->exists) {
            $contact->source = MarketingContactSource::Order;
            $contact->subscribed = true;
        }

        if ($order->customer_name && ! $contact->name) {
            $contact->name = $order->customer_name;
        }

        if ($order->customer_phone && ! $contact->phone) {
            $contact->phone = $order->customer_phone;
        }

        $contact->save();

        $this->refreshOrderStats($contact);

        return $contact;
    }

    public function refreshOrderStats(MarketingContact $contact): void
    {
        $stats = Order::query()
            ->where('shop_id', $contact->shop_id)
            ->whereRaw('LOWER(customer_email) = ?', [Str::lower($contact->email)])
            ->selectRaw('COUNT(*) as order_count')
            ->selectRaw('SUM(total) as total_spent')
            ->selectRaw('MAX(created_at) as last_order_at')
            ->first();

        $contact->update([
            'order_count' => (int) ($stats->order_count ?? 0),
            'total_spent' => (float) ($stats->total_spent ?? 0),
            'last_order_at' => $stats->last_order_at,
        ]);
    }

    /**
     * @param  array<int, array{email: string, name?: ?string}>  $rows
     * @return array{imported: int, skipped: int}
     */
    public function importRows(array $rows, MarketingContactSource $source = MarketingContactSource::Import): array
    {
        $shopId = $this->shopContext->id();
        $imported = 0;
        $skipped = 0;

        foreach ($rows as $row) {
            $email = Str::lower(trim($row['email'] ?? ''));

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $skipped++;

                continue;
            }

            $contact = MarketingContact::query()->firstOrNew([
                'shop_id' => $shopId,
                'email' => $email,
            ]);

            if ($contact->exists) {
                if (! empty($row['name']) && ! $contact->name) {
                    $contact->name = $row['name'];
                    $contact->save();
                }
                $skipped++;

                continue;
            }

            $contact->fill([
                'name' => $row['name'] ?? null,
                'source' => $source,
                'subscribed' => true,
            ]);
            $contact->save();
            $imported++;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }

    /**
     * @return Collection<int, array{email: string, name?: ?string}>
     */
    public function parseBulkEmails(string $text): Collection
    {
        $parts = preg_split('/[\s,;]+/', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return collect($parts)
            ->map(fn (string $part) => trim($part))
            ->filter()
            ->unique()
            ->map(fn (string $email) => ['email' => $email]);
    }

    /**
     * @return Collection<int, array{email: string, name?: ?string}>
     */
    public function parseCsv(string $contents): Collection
    {
        $lines = preg_split('/\r\n|\r|\n/', $contents) ?: [];
        $rows = collect();

        foreach ($lines as $index => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            $cells = str_getcsv($line);
            if ($index === 0 && $this->looksLikeHeader($cells)) {
                continue;
            }

            $email = Str::lower(trim($cells[0] ?? ''));
            $name = trim($cells[1] ?? '') ?: null;

            if ($email !== '') {
                $rows->push(['email' => $email, 'name' => $name]);
            }
        }

        return $rows;
    }

    /**
     * @param  array<int, string>  $cells
     */
    protected function looksLikeHeader(array $cells): bool
    {
        $first = Str::lower($cells[0] ?? '');

        return in_array($first, ['email', 'e-mail', 'mail'], true);
    }
}
