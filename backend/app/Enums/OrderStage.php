<?php

namespace App\Enums;

enum OrderStage: string
{
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Confirmed = 'confirmed';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Assigned = 'assigned';
    case PickedUp = 'picked_up';
    case OnTheWay = 'on_the_way';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function next(bool $driver): ?self
    {
        return $driver ? match ($this) {
            self::Assigned => self::PickedUp,
            self::PickedUp => self::OnTheWay,
            self::OnTheWay => self::Delivered,
            default => null,
        } : match ($this) {
            self::Paid => self::Confirmed,
            self::Confirmed => self::Preparing,
            self::Preparing => self::Ready,
            default => null,
        };
    }
}
