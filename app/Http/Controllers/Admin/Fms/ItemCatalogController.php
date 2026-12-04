<?php

namespace App\Http\Controllers\Admin\Fms;

use App\Http\Controllers\Controller;
use App\Models\ItemCatalog;
use App\Services\ItemCatalog\ItemCatalogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ItemCatalogController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless(in_array(auth()->user()->role, ['admin', 'accountant'], true), 403);
            return $next($request);
        });
    }

    public function index(Request $request, ItemCatalogService $catalog)
    {
        $search = $request->input('search', '');
        $status = $request->input('status', 'active');
        $category = $request->input('category', '');

        $query = ItemCatalog::query();
        if ($status !== 'all') {
            $query->where('status', $status);
        }
        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('item_code', 'ilike', $like)
                  ->orWhere('item_name', 'ilike', $like)
                  ->orWhere('category', 'ilike', $like);
            });
        }
        if (filled($category)) {
            $query->where('category', $category);
        }

        $items = $query->orderBy('item_code')->paginate(15)->withQueryString();
        $categories = ItemCatalog::distinct()->orderBy('category')->pluck('category');

        return view('admin.fms.item-catalogs.index', compact('items', 'categories', 'search', 'status', 'category'));
    }

    public function create()
    {
        return view('admin.fms.item-catalogs.create');
    }

    public function store(Request $request, ItemCatalogService $catalog)
    {
        $data = $request->validate([
            'item_code' => 'required|string|max:100|unique:item_catalogs,item_code',
            'item_name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'unit_of_measurement' => 'required|string|max:50',
            'reference_unit_price' => 'nullable|numeric|min:0|max:999999999999.99',
            'available_stock' => 'nullable|integer|min:0',
            'source_system' => 'required|in:LOCAL,PCMS',
            'status' => 'required|in:active,inactive',
        ]);

        DB::transaction(function () use ($data) {
            ItemCatalog::create($data);
        });

        return redirect()->route('admin.item-catalogs.index')
            ->with('success', 'Item added to catalog.');
    }

    public function edit(ItemCatalog $item)
    {
        return view('admin.fms.item-catalogs.edit', compact('item'));
    }

    public function update(Request $request, ItemCatalog $item, ItemCatalogService $catalog)
    {
        $data = $request->validate([
            'item_name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'unit_of_measurement' => 'required|string|max:50',
            'reference_unit_price' => 'nullable|numeric|min:0|max:999999999999.99',
            'available_stock' => 'nullable|integer|min:0',
            'source_system' => 'required|in:LOCAL,PCMS',
            'status' => 'required|in:active,inactive',
        ]);

        $item->update($data);

        return redirect()->route('admin.item-catalogs.index')
            ->with('success', 'Item catalog updated.');
    }

    public function toggle(ItemCatalog $item)
    {
        $item->update(['status' => $item->status === 'active' ? 'inactive' : 'active']);

        return redirect()->route('admin.item-catalogs.index')
            ->with('success', 'Item status changed to '.$item->status.'.');
    }

    public function show(ItemCatalog $item)
    {
        return view('admin.fms.item-catalogs.show', compact('item'));
    }
}
