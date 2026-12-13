@if ($order->shipping_method)
    <p>Shipping method {{ $order->shipping_method }}</p>
@endif
@if ($order->shipped_at)
    <p>Shipped {{ \Illuminate\Support\Carbon::parse($order->shipped_at)->format('d M Y, H:i') }}</p>
@endif
@if ($order->tracking_number)
    <p>Tracking {{ $order->tracking_carrier }} · {{ $order->tracking_number }}</p>
@endif
@if (in_array($order->status, ['ready', 'completed'], true) && filled($order->pickup_instructions))
    <h3>Pickup instructions</h3>
    <p style="white-space: pre-wrap; overflow-wrap: anywhere">{{ $order->pickup_instructions }}</p>
@endif
