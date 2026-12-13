<?php

namespace App\Http\Controllers;

use App\Support\XkarAccess;
use App\Support\XkarModules;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

final class XkarStoreInsightsController extends Controller
{
    private function authorizeStore(Request $request): void
    {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        abort_unless(isset(XkarModules::enabled()['store']), 404);
    }

    public function reports(Request $request)
    {
        $this->authorizeStore($request);
        $filters = $request->validate([
            'from' => 'nullable|required_with:to|date_format:Y-m-d',
            'to' => 'nullable|required_with:from|date_format:Y-m-d|after_or_equal:from',
        ]);
        $from = Carbon::parse($filters['from'] ?? now()->subDays(29)->toDateString())->startOfDay();
        $to = Carbon::parse($filters['to'] ?? now()->toDateString())->startOfDay();
        $end = $to->copy()->addDay();
        $totalsByStatus = DB::table('xkar_store_orders')->where('created_at', '>=', $from)->where('created_at', '<', $end)
            ->selectRaw('status, COUNT(*) AS order_count')
            ->groupBy('status')->pluck('order_count', 'status');
        $paid = DB::table('xkar_store_orders')->where('paid_at', '>=', $from)->where('paid_at', '<', $end);
        $sales = (clone $paid)->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS total, COALESCE(SUM(shipping), 0) AS shipping')->first();
        $items = DB::table('xkar_store_order_items as items')->joinSub((clone $paid)->select('id'), 'paid', 'paid.id', '=', 'items.order_id')
            ->select('items.sku', 'items.description')->selectRaw('SUM(items.quantity) AS units, SUM(items.price * items.quantity) AS sales')
            ->groupBy('items.sku', 'items.description')->orderByDesc('sales')->orderBy('items.sku')->orderBy('items.description')
            ->paginate(25)->withQueryString();

        return view('xkar-cms.store.reports', compact('from', 'to', 'totalsByStatus', 'sales', 'items'));
    }

    public function statistics(Request $request)
    {
        $this->authorizeStore($request);
        $products = DB::table('xkar_store_products')->selectRaw('published, COUNT(*) AS total')->groupBy('published')->pluck('total', 'published');
        $inventory = DB::table('xkar_store_variants as variant')->join('xkar_store_products as product', 'product.id', '=', 'variant.product_id')
            ->where('variant.active', true)->where('product.published', true);
        $available = (clone $inventory)->sum('variant.stock');
        $outOfStock = (clone $inventory)->where('variant.stock', 0)->count();
        $pending = DB::table('xkar_store_orders')->where('status', 'pending')->count();
        $newQuotes = DB::table('xkar_store_quotes')->where('status', 'new')->count();
        $buyers = DB::table('xkar_store_orders')->selectRaw('LOWER(email) AS buyer_email')->groupByRaw('LOWER(email)');
        $buyerCount = DB::query()->fromSub($buyers, 'buyers')->count();

        return view('xkar-cms.store.statistics', compact('products', 'available', 'outOfStock', 'pending', 'newQuotes', 'buyerCount'));
    }

    public function customers(Request $request)
    {
        $this->authorizeStore($request);
        $email = $request->validate(['email' => 'nullable|string|max:254'])['email'] ?? '';
        $customers = DB::table('xkar_store_orders')
            ->when($email !== '', fn ($query) => $query->whereLike('email', '%'.$email.'%'))
            ->selectRaw('LOWER(email) AS email, COUNT(*) AS order_count, MAX(created_at) AS last_order_at')
            ->groupByRaw('LOWER(email)')->orderByDesc('last_order_at')->orderBy('email')->paginate(25)->withQueryString();

        return view('xkar-cms.store.customers', compact('customers', 'email'));
    }
}
