<?php

namespace App\Policies;

use App\Models\User;

class LowStockAlertPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('low_stock_alerts.view');
    }
}