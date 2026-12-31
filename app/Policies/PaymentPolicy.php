<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('payments.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        if (!$user->can('payments.view')) {
            return false;
        }

        return $this->canAccessPayment($user, $payment);
    }

    public function create(User $user): bool
    {
        return $user->can('payments.create');
    }

    public function recordCash(User $user): bool
    {
        return $user->can('payments.record_cash');
    }

    public function verify(User $user): bool
    {
        return $user->can('payments.verify');
    }

    public function refund(User $user, Payment $payment): bool
    {
        if (!$user->can('payments.refund')) {
            return false;
        }

        if (!$this->canAccessPayment($user, $payment)) {
            return false;
        }

        return in_array($payment->status, [
            'paid',
            'partially_refunded',
        ], true) && $payment->is_verified;
    }

    protected function canAccessPayment(
        User $user,
        Payment $payment
    ): bool {
        $order = $payment->order;

        if (!$order || $order->trashed()) {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        if (
            (int) $user->restaurant_id !==
            (int) $order->restaurant_id
        ) {
            return false;
        }

        if ($user->hasRole('restaurant_admin')) {
            return true;
        }

        if ($user->hasAnyRole(['branch_manager', 'staff'])) {
            return $user->branches()
                ->where('branches.id', $order->branch_id)
                ->wherePivot('status', 'active')
                ->exists();
        }

        return false;
    }
}