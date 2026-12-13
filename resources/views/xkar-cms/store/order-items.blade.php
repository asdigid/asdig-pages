<ul>
    @foreach ($items as $item)
        <li>{{ $item->description }} · {{ $item->quantity }} × Rp {{ number_format($item->price, 0, ',', '.') }}</li>
    @endforeach
</ul>
<p>Shipping Rp {{ number_format($order->shipping, 0, ',', '.') }}</p>
<p><strong>Total Rp {{ number_format($order->total, 0, ',', '.') }}</strong></p>
