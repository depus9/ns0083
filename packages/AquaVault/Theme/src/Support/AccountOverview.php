<?php

namespace AquaVault\Theme\Support;

use Illuminate\Support\Collection;
use Webkul\Customer\Contracts\Customer;
use Webkul\Customer\Contracts\CustomerAddress;
use Webkul\Sales\Models\Order;

class AccountOverview
{
    /**
     * Number of orders the overview lists.
     */
    public const RECENT_ORDER_COUNT = 3;

    /**
     * Badge class and translation key of each order status, matching the orders list.
     */
    public const STATUS_LABELS = [
        Order::STATUS_PENDING => ['label-pending', 'pending'],
        Order::STATUS_PENDING_PAYMENT => ['label-pending', 'pending-payment'],
        Order::STATUS_PROCESSING => ['label-processing', 'processing'],
        Order::STATUS_COMPLETED => ['label-active', 'completed'],
        Order::STATUS_CANCELED => ['label-canceled', 'canceled'],
        Order::STATUS_CLOSED => ['label-closed', 'closed'],
        Order::STATUS_FRAUD => ['label-canceled', 'fraud'],
    ];

    /**
     * Create a new instance for a signed-in customer.
     */
    public function __construct(protected Customer $customer) {}

    /**
     * Get the customer's latest orders, newest first.
     */
    public function recentOrders(): Collection
    {
        return $this->customer->orders()
            ->latest('id')
            ->limit(self::RECENT_ORDER_COUNT)
            ->get();
    }

    /**
     * Count every order the customer has placed.
     */
    public function orderCount(): int
    {
        return $this->customer->orders()->count();
    }

    /**
     * Count the products the customer saved to their wishlist on the current channel.
     */
    public function wishlistCount(): int
    {
        return $this->customer->wishlist_items()
            ->where('channel_id', core()->getCurrentChannel()->id)
            ->count();
    }

    /**
     * Count the customer's saved addresses.
     */
    public function addressCount(): int
    {
        return $this->customer->addresses()->count();
    }

    /**
     * Get the address the customer marked as default, or their first one when none is.
     */
    public function primaryAddress(): ?CustomerAddress
    {
        return $this->customer->default_address
            ?? $this->customer->addresses()->oldest('id')->first();
    }

    /**
     * Get the badge class and label of an order status.
     *
     * @return array{class: string, label: string}
     */
    public static function statusLabel(string $status): array
    {
        [$class, $key] = self::STATUS_LABELS[$status] ?? ['label-info', null];

        return [
            'class' => $class,
            'label' => $key ? trans('shop::app.customers.account.orders.status.options.'.$key) : ucfirst(str_replace('_', ' ', $status)),
        ];
    }
}
