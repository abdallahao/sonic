<?php

namespace App\Notifications;

use App\Events\OrderNotificationStored;
use App\Models\User;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class OrderStatusNotification extends Notification
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(
        private readonly int $orderId,
        private readonly string $event,
        private readonly ?string $status = null,
        private readonly string $message = '',
        private readonly array $extra = [],
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return array_merge([
            'order_id' => $this->orderId,
            'event' => $this->event,
            'status' => $this->status,
            'message' => $this->message,
        ], $this->extra);
    }

    /**
     * Deliver a database notification once per user and dedupe key.
     */
    public static function sendOnce(
        int $userId,
        string $event,
        int $orderId,
        ?string $status,
        string $message,
        string $dedupeKey,
        array $extra = [],
    ): void {
        $user = User::query()->find($userId);

        if (! $user) {
            return;
        }

        // Deterministic id turns notification replay into a no-op at the primary key.
        $id = Uuid::uuid5(Uuid::NAMESPACE_URL, "sonic:notification:{$userId}:{$dedupeKey}")->toString();

        if (DB::table('notifications')->where('id', $id)->exists()) {
            return;
        }

        $notification = new self($orderId, $event, $status, $message, $extra);
        $notification->id = $id;

        $user->notify($notification);
        event(new OrderNotificationStored($userId, $id));
    }
}
