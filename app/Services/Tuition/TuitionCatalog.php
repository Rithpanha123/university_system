<?php

namespace App\Services\Tuition;

use App\Models\InvoiceStatus;
use App\Models\MoneyType;
use App\Models\PaymentMethod;
use RuntimeException;

/**
 * Resolves the legacy lookup table ids (invoice_statuses, payment_methods,
 * money_types) by name so nothing is hard-coded to a database id.
 */
class TuitionCatalog
{
    /** @var array<string, int> */
    private array $statusIds = [];

    /** @var array<string, int> */
    private array $methodIds = [];

    /** @var array<string, int> */
    private array $moneyTypeIds = [];

    public function statusId(string $key): int
    {
        if (isset($this->statusIds[$key])) {
            return $this->statusIds[$key];
        }

        $name = (string) (config('tuition.statuses.'.$key) ?? $key);

        $id = InvoiceStatus::query()
            ->whereRaw('LOWER(status_name) = ?', [mb_strtolower($name)])
            ->value('status_id');

        if (! $id) {
            throw new RuntimeException("Invoice status '{$name}' was not found in invoice_statuses.");
        }

        return $this->statusIds[$key] = (int) $id;
    }

    /**
     * @return array<int, int> unpaid status ids (pending, partial, overdue)
     */
    public function openStatusIds(): array
    {
        return [
            $this->statusId('pending'),
            $this->statusId('partial'),
            $this->statusId('overdue'),
        ];
    }

    public function paymentMethodId(string $gateway): int
    {
        if (isset($this->methodIds[$gateway])) {
            return $this->methodIds[$gateway];
        }

        $name = (string) (config('tuition.methods.'.$gateway) ?? $gateway);

        $id = PaymentMethod::query()
            ->whereRaw('LOWER(payment_method_name) = ?', [mb_strtolower($name)])
            ->value('payment_method_id');

        if (! $id) {
            throw new RuntimeException("Payment method '{$name}' was not found in payment_methods. Run php artisan migrate.");
        }

        return $this->methodIds[$gateway] = (int) $id;
    }

    public function moneyTypeId(string $currency): int
    {
        $currency = strtoupper($currency);

        if (isset($this->moneyTypeIds[$currency])) {
            return $this->moneyTypeIds[$currency];
        }

        $id = MoneyType::query()
            ->whereRaw('LOWER(money_type_name) LIKE ?', [mb_strtolower($currency).'%'])
            ->value('money_type_id');

        if (! $id) {
            throw new RuntimeException("Money type for currency '{$currency}' was not found in money_types.");
        }

        return $this->moneyTypeIds[$currency] = (int) $id;
    }
}
