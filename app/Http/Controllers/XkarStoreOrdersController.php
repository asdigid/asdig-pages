<?php

namespace App\Http\Controllers;

use App\Support\XkarAccess;
use App\Support\XkarModules;
use App\Support\XkarStoreShipping;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class XkarStoreOrdersController extends Controller
{
    public const STATUSES = [
        'pending' => 'Awaiting payment', 'paid' => 'Paid', 'ready' => 'Ready for pickup',
        'shipped' => 'Shipped', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
    ];

    private function authorizeStore(Request $request): void
    {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $this->requireEnabled();
    }

    private function requireEnabled(): void
    {
        abort_unless(isset(XkarModules::enabled()['store']), 404);
    }

    private function settings(): array
    {
        return DB::table('xkar_cms_settings')->whereIn('key', ['store_payment', 'store_pickup', 'store_shipping', 'store_pickup_instructions'])
            ->pluck('value', 'key')->all();
    }

    private function sellable(): Builder
    {
        return DB::table('xkar_store_variants as variant')->join('xkar_store_products as product', 'product.id', '=', 'variant.product_id')
            ->where('variant.active', true)->where('product.published', true);
    }

    public function inventory(Request $request)
    {
        $this->authorizeStore($request);
        $products = DB::table('xkar_store_products')->orderBy('title')->get(['id', 'title']);
        $id = $request->validate(['edit' => 'nullable|integer|min:1'])['edit'] ?? null;
        $variant = $id ? DB::table('xkar_store_variants')->find($id) : null;
        abort_if($id && !$variant, 404);
        $variants = DB::table('xkar_store_variants as variant')->join('xkar_store_products as product', 'product.id', '=', 'variant.product_id')
            ->orderBy('product.title')->orderBy('variant.id')->paginate(25, ['variant.*', 'product.title']);

        return view('xkar-cms.store.inventory', compact('products', 'variant', 'variants'));
    }

    public function saveVariant(Request $request, ?int $id = null)
    {
        $this->authorizeStore($request);
        $sku = Rule::unique('xkar_store_variants', 'sku');
        $query = DB::table('xkar_store_variants')->where('id', $id);
        $variant = $id === null ? null : $query->first();
        abort_if($id !== null && !$variant, 404);
        if ($variant) {
            $sku->ignore($variant->id);
        }
        $data = $request->validate([
            'product_id' => 'required|integer|exists:xkar_store_products,id',
            'sku' => ['required', 'string', 'max:80', $sku],
            'name' => 'required|string|max:120',
            'price' => 'required|integer|min:1|max:999999999999',
            'stock' => 'required|integer|min:0|max:1000000',
            'active' => 'required|boolean',
            'original_stock' => $variant ? 'required|integer|min:0' : 'nullable|integer',
        ]);
        $original = $data['original_stock'] ?? null;
        unset($data['original_stock']);
        if ($variant) {
            abort_unless((int) $data['product_id'] === (int) $variant->product_id, 422);
            DB::transaction(function () use ($query, $original, $data) {
                $current = (clone $query)->lockForUpdate()->first();
                abort_unless($current, 404);
                if ((int) $current->stock !== (int) $original) {
                    throw ValidationException::withMessages(['stock' => 'Stock changed. Reload the variant before editing.']);
                }
                $query->update($data);
            }, 3);
        } else {
            DB::table('xkar_store_variants')->insert($data);
        }

        return redirect()->route('xkar.store.inventory', [], 303)->with('saved', 'Inventory saved.');
    }

    public function cart(Request $request)
    {
        $this->requireEnabled();
        $cart = $request->session()->get('xkar_store_cart', []);
        $variants = $this->sellable()->whereIn('variant.id', array_keys($cart))
            ->get(['variant.*', 'product.title'])->keyBy('id');
        $settings = $this->settings();
        $deliveryOptions = XkarStoreShipping::options($settings);
        $checkoutKey = $request->session()->get('xkar_store_checkout');
        if (!$checkoutKey) {
            $checkoutKey = (string) Str::uuid();
            $request->session()->put('xkar_store_checkout', $checkoutKey);
        }

        return view('xkar-cms.store.cart', compact('cart', 'variants', 'settings', 'checkoutKey', 'deliveryOptions'));
    }

    public function updateCart(Request $request, int $id)
    {
        $this->requireEnabled();
        $quantity = (int) $request->validate(['quantity' => 'required|integer|min:0|max:100'])['quantity'];
        $cart = $request->session()->get('xkar_store_cart', []);
        if ($quantity) {
            $variant = $this->sellable()->where('variant.id', $id)->first(['variant.stock']);
            abort_unless($variant, 404);
            if ($quantity > $variant->stock || (!isset($cart[$id]) && count($cart) >= 30)) {
                throw ValidationException::withMessages(['quantity' => 'The quantity or cart size exceeds the available limit.']);
            }
            $cart[$id] = $quantity;
        } else {
            unset($cart[$id]);
        }
        $request->session()->put('xkar_store_cart', $cart);

        return redirect()->route('xkar.store.cart', [], 303);
    }

    public function checkout(Request $request)
    {
        $this->requireEnabled();
        $settings = $this->settings();
        $data = $request->validate([
            'key' => 'required|uuid', 'name' => 'required|string|max:120', 'email' => 'required|email|max:254',
            'delivery' => 'required|string|max:32', 'address' => 'nullable|string|max:1000',
        ]);
        $reference = $request->session()->get('xkar_store_checkout');
        if ($request->session()->get('xkar_store_last_order') === $data['key']) {
            return redirect()->route('xkar.store.receipt', $data['key'], 303);
        }
        abort_unless($reference && hash_equals($reference, $data['key']), 419);
        $cart = $request->session()->get('xkar_store_cart', []);
        DB::transaction(function () use ($reference, $cart, $settings, $data) {
            $orders = DB::table('xkar_store_orders');
            if ((clone $orders)->where('reference', $reference)->exists()) {
                return;
            }
            $option = XkarStoreShipping::options($settings)[$data['delivery']] ?? null;
            if (!$cart || blank($settings['store_payment'] ?? null) || !$option) {
                throw ValidationException::withMessages(['delivery' => 'Checkout is unavailable for the selected option.']);
            }
            $delivery = $data['delivery'] === 'pickup' ? 'pickup' : 'shipping';
            if ($delivery === 'shipping' && blank($data['address'] ?? null)) {
                throw ValidationException::withMessages(['address' => 'Enter a shipping address.']);
            }
            $variants = $this->sellable()->whereIn('variant.id', array_keys($cart))->orderBy('variant.id')->lockForUpdate()
                ->get(['variant.*', 'product.title'])->keyBy('id');
            if ((clone $orders)->where('reference', $reference)->lockForUpdate()->first()) {
                return;
            }
            $shipping = $option['fee'];
            $total = $shipping;
            $items = [];
            foreach ($cart as $id => $quantity) {
                $variant = $variants->get($id);
                if (!$variant || $variant->stock < $quantity) {
                    throw ValidationException::withMessages(['cart' => 'An item is no longer available in the requested quantity. Update your cart.']);
                }
                $total += $variant->price * $quantity;
                $items[] = [
                    'variant_id' => $id, 'description' => $variant->title.' · '.$variant->name,
                    'sku' => $variant->sku, 'quantity' => $quantity, 'price' => $variant->price,
                ];
                DB::table('xkar_store_variants')->where('id', $id)->decrement('stock', $quantity);
            }
            $order = $orders->insertGetId([
                'reference' => $reference, 'name' => $data['name'], 'email' => $data['email'], 'delivery' => $delivery,
                'address' => $delivery === 'shipping' ? ($data['address'] ?? null) : null,
                'shipping_method' => $delivery === 'shipping' ? $option['name'] : null,
                'pickup_instructions' => $delivery === 'pickup' ? ($settings['store_pickup_instructions'] ?? null) : null,
                'shipping' => $shipping, 'total' => $total, 'payment_instructions' => $settings['store_payment'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('xkar_store_order_items')->insert(array_map(fn ($item) => $item + ['order_id' => $order], $items));
        }, 3);
        $request->session()->forget(['xkar_store_cart', 'xkar_store_checkout']);
        $request->session()->put('xkar_store_last_order', $reference);

        return redirect()->route('xkar.store.receipt', $reference, 303);
    }

    public function receipt(string $reference)
    {
        $this->requireEnabled();
        $order = DB::table('xkar_store_orders')->where('reference', $reference)->first();
        abort_unless($order, 404);
        $items = DB::table('xkar_store_order_items')->where('order_id', $order->id)->get();

        return response()->view('xkar-cms.store.receipt', compact('order', 'items'))
            ->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'no-referrer');
    }

    public function orders(Request $request)
    {
        $this->authorizeStore($request);
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(self::STATUSES))]])['status'] ?? null;
        $orders = DB::table('xkar_store_orders')->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(25)->withQueryString();

        return view('xkar-cms.store.orders', compact('orders', 'status'));
    }

    private function transitions(object $order): array
    {
        return match ($order->status) {
            'pending' => ['paid' => 'Confirm payment', 'cancelled' => 'Cancel and restock'],
            'paid' => $order->delivery === 'pickup' ? ['ready' => 'Mark ready for pickup'] : ['shipped' => 'Mark shipped'],
            'ready', 'shipped' => ['completed' => 'Mark completed'],
            default => [],
        };
    }

    public function order(Request $request, int $id)
    {
        $this->authorizeStore($request);
        $order = DB::table('xkar_store_orders')->find($id);
        abort_unless($order, 404);
        $items = DB::table('xkar_store_order_items')->where('order_id', $id)->get();
        $transitions = $this->transitions($order);

        return view('xkar-cms.store.order', compact('order', 'items', 'transitions'));
    }

    public function updateOrder(Request $request, int $id)
    {
        $this->authorizeStore($request);
        $status = $request->validate(['status' => ['required', Rule::in(array_keys(self::STATUSES))]])['status'];
        $tracking = $status === 'shipped' ? $request->validate([
            'tracking_carrier' => 'nullable|required_with:tracking_number|string|max:120',
            'tracking_number' => 'nullable|required_with:tracking_carrier|string|max:120',
        ]) : [];
        DB::transaction(function () use ($id, $status, $tracking) {
            $query = DB::table('xkar_store_orders')->where('id', $id);
            $order = (clone $query)->lockForUpdate()->first();
            abort_unless($order, 404);
            if ($order->status === $status) {
                return;
            }
            abort_unless(isset($this->transitions($order)[$status]), 409);
            if ($status === 'cancelled') {
                $items = DB::table('xkar_store_order_items')->where('order_id', $id)->orderBy('variant_id')->get();
                foreach ($items as $item) {
                    DB::table('xkar_store_variants')->where('id', $item->variant_id)->increment('stock', $item->quantity);
                }
            }
            $changes = ['status' => $status, 'updated_at' => now()];
            if ($status === 'shipped') {
                $changes += $tracking + ['shipped_at' => now()];
            }
            if ($status === 'paid') {
                $changes['paid_at'] = now();
            }
            $query->update($changes);
        }, 3);

        return redirect()->route('xkar.store.order', $id, 303)->with('saved', 'Order updated.');
    }

    public function shipping(Request $request)
    {
        $this->authorizeStore($request);
        $methods = XkarStoreShipping::methods()->orderBy('name')->orderBy('id')->paginate(25);
        $edit = $request->validate(['edit' => 'nullable|integer|min:1'])['edit'] ?? null;
        $method = $edit ? XkarStoreShipping::methods()->find($edit) : null;
        abort_if($edit && !$method, 404);

        return view('xkar-cms.store.shipping', compact('methods', 'method'));
    }

    public function saveShipping(Request $request, ?int $id = null)
    {
        $this->authorizeStore($request);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'estimate' => 'nullable|string|max:120',
            'fee' => 'required|integer|min:0|max:999999999999', 'active' => 'required|boolean',
        ]);
        if ($id === null) {
            XkarStoreShipping::methods()->insert($data);
        } else {
            $query = XkarStoreShipping::methods()->where('id', $id);
            abort_unless((clone $query)->exists(), 404);
            $query->update($data);
        }

        return redirect()->route('xkar.store.shipping', [], 303)->with('saved', 'Shipping method saved.');
    }

    public function checkoutSettings(Request $request)
    {
        $this->authorizeStore($request);

        return view('xkar-cms.store.checkout-settings', ['settings' => $this->settings()]);
    }

    public function saveCheckoutSettings(Request $request)
    {
        $this->authorizeStore($request);
        $data = $request->validate([
            'store_payment' => 'nullable|string|max:2000',
            'store_pickup' => 'required|boolean',
            'store_pickup_instructions' => 'nullable|string|max:2000',
            'store_shipping' => 'nullable|integer|min:0|max:999999999999',
        ]);
        $rows = [];
        foreach (['store_payment', 'store_pickup', 'store_shipping', 'store_pickup_instructions'] as $key) {
            $rows[] = ['key' => $key, 'value' => (string) ($data[$key] ?? '')];
        }
        DB::table('xkar_cms_settings')->upsert($rows, ['key'], ['value']);

        return redirect()->route('xkar.store.checkout-settings', [], 303)->with('saved', 'Checkout settings saved.');
    }
}
