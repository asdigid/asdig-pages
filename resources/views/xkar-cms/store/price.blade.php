<p>{{ $product->price_idr === null ? 'Price on request' : 'Rp '.number_format($product->price_idr, 0, ',', '.') }}</p>
