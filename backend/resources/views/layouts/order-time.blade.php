<span class="order-time" dir="ltr">
    @foreach (explode(' ', (string) ($order->created_at ?? $t['none']), 2) as $part)
        <span>{{ $part }}</span>
    @endforeach
</span>
