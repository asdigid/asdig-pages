<?php

namespace App\Http\Controllers;

use App\Support\XkarAccess;
use App\Support\XkarModules;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

final class XkarStoreController extends Controller
{
    public const QUOTE_STATUSES = ['new' => 'New', 'following_up' => 'Following up', 'closed' => 'Closed'];

    private function authorizeStore(Request $request): void
    {
        abort_unless(XkarAccess::context($request->user()->id)['admin'], 403);
        $this->requireEnabled();
    }

    private function requireEnabled(): void
    {
        abort_unless(isset(XkarModules::enabled()['store']), 404);
    }

    private function products(): Builder
    {
        return DB::table('xkar_store_products');
    }

    private function photos(): Builder
    {
        return DB::table('xkar_cms_media')->whereNull('archived_at');
    }

    public function catalog(Request $request)
    {
        $this->requireEnabled();
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'category' => 'nullable|integer|min:1']);
        $products = $this->products()->where('published', true)
            ->when($filters['q'] ?? null, fn ($query, $q) => $query->whereLike('title', '%'.$q.'%'))
            ->when($filters['category'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->orderBy('title')->orderBy('id')->paginate(20)->withQueryString();
        $categories = DB::table('xkar_store_categories')->orderBy('name')->get();
        $photoIds = $products->getCollection()->flatMap(fn ($product) => array_slice(json_decode($product->photos ?? '[]', true), 0, 1));
        $photos = $this->photos()->whereIn('id', $photoIds)->get()->keyBy('id');

        return view('xkar-cms.store.catalog', compact('products', 'categories', 'photos'));
    }

    public function product(string $slug)
    {
        $this->requireEnabled();
        $product = $this->products()->where('published', true)->where('slug', $slug)->first();
        abort_unless($product, 404);
        $photos = $this->photos()->whereIn('id', json_decode($product->photos ?? '[]', true))->orderBy('id')->get();

        $variants = DB::table('xkar_store_variants')->where('product_id', $product->id)->where('active', true)->orderBy('id')->get();

        return view('xkar-cms.store.product', compact('product', 'photos', 'variants'));
    }

    public function requestQuote(Request $request, string $slug)
    {
        $this->requireEnabled();
        $product = $this->products()->where('published', true)->where('slug', $slug)->first();
        abort_unless($product, 404);
        $data = $request->validate([
            'name' => 'required|string|max:120', 'email' => 'required|email|max:254',
            'quantity' => 'required|integer|min:1|max:1000000', 'message' => 'nullable|string|max:2000',
            'website' => 'prohibited',
        ]);
        unset($data['website']);
        DB::table('xkar_store_quotes')->insert($data + [
            'product_id' => $product->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('xkar.store.public.product', $slug, 303)->with('saved', 'Your quote request was sent.');
    }

    public function manageProducts(Request $request)
    {
        $this->authorizeStore($request);
        $edit = $request->validate(['edit' => 'nullable|integer|min:1'])['edit'] ?? null;
        $product = $edit ? $this->products()->find($edit) : null;
        abort_if($edit && !$product, 404);
        $products = $this->products()->latest('id')->paginate(20);
        $categories = DB::table('xkar_store_categories')->orderBy('name')->get();
        $photos = $this->photos()->orderBy('name')->orderBy('id')->get(['id', 'name']);
        $selectedPhotos = json_decode($product->photos ?? '[]', true);

        return view('xkar-cms.store.products', compact('product', 'products', 'categories', 'photos', 'selectedPhotos'));
    }

    public function saveProduct(Request $request, ?int $id = null)
    {
        $this->authorizeStore($request);
        $query = $this->products()->where('id', $id);
        $existing = $id === null ? null : $query->first();
        abort_if($id !== null && !$existing, 404);
        $uniqueSlug = Rule::unique('xkar_store_products', 'slug');
        if ($existing) {
            $uniqueSlug->ignore($existing->id);
        }
        $data = $request->validate([
            'title' => 'required|string|max:160',
            'slug' => ['required', 'string', 'max:160', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $uniqueSlug],
            'description' => 'required|string|max:10000', 'specifications' => 'nullable|string|max:10000',
            'category_id' => 'nullable|integer|exists:xkar_store_categories,id',
            'photos' => 'nullable|array|max:8',
            'photos.*' => ['required', 'integer', 'distinct', Rule::exists('xkar_cms_media', 'id')->whereNull('archived_at')],
            'price_idr' => 'nullable|integer|min:0|max:999999999999', 'published' => 'required|boolean',
        ]);
        $data['photos'] = json_encode(array_values($data['photos'] ?? []), JSON_THROW_ON_ERROR);
        if ($existing) {
            $query->update($data + ['updated_at' => now()]);
        } else {
            $this->products()->insert($data + ['created_at' => now(), 'updated_at' => now()]);
        }

        return redirect()->route('xkar.store.products', [], 303)->with('saved', 'Product saved.');
    }

    public function categories(Request $request)
    {
        $this->authorizeStore($request);
        $categories = DB::table('xkar_store_categories')->orderBy('name')->paginate(25);

        return view('xkar-cms.store.categories', compact('categories'));
    }

    public function saveCategory(Request $request, ?int $id = null)
    {
        $this->authorizeStore($request);
        $query = DB::table('xkar_store_categories');
        $category = $id === null ? null : (clone $query)->find($id);
        abort_if($id !== null && !$category, 404);
        $unique = Rule::unique('xkar_store_categories', 'name');
        if ($category) {
            $unique->ignore($category->id);
        }
        $data = $request->validate(['name' => ['required', 'string', 'max:120', $unique]]);
        if ($category) {
            $query->where('id', $id)->update($data);
        } else {
            $query->insert($data);
        }

        return redirect()->route('xkar.store.categories', [], 303)->with('saved', 'Category saved.');
    }

    public function quotes(Request $request)
    {
        $this->authorizeStore($request);
        $status = $request->validate(['status' => ['nullable', Rule::in(array_keys(self::QUOTE_STATUSES))]])['status'] ?? null;
        $quotes = DB::table('xkar_store_quotes as quote')->join('xkar_store_products as product', 'product.id', '=', 'quote.product_id')
            ->when($status, fn ($query) => $query->where('quote.status', $status))
            ->orderByDesc('quote.id')->paginate(20, ['quote.*', 'product.title as product_title'])->withQueryString();

        return view('xkar-cms.store.quotes', compact('quotes', 'status'));
    }

    public function updateQuote(Request $request, int $id)
    {
        $this->authorizeStore($request);
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(self::QUOTE_STATUSES))]]);
        $query = DB::table('xkar_store_quotes')->where('id', $id);
        abort_unless($query->exists(), 404);
        $query->update($data + ['updated_at' => now()]);

        return back(303)->with('saved', 'Quote status saved.');
    }
}
