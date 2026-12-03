<?php
namespace App\Http\Controllers;

use App\Models\Ingredient;
use App\Models\Supply;
use App\Models\Recipe;
use App\Models\StockAdjustment;
use App\Models\Product;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function __construct(private AuditService $audit)
    {
    }

    /* ---------- Ingredients ---------- */
    public function ingredients()
    {
        return response()->json(['ingredients' => Ingredient::orderBy('name')->get()]);
    }

    public function storeIngredient(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'unit' => 'nullable|string|max:30',
            'stock_qty' => 'nullable|numeric|min:0',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $ing = Ingredient::create($d);
        $this->audit->log('ingredient_create', $ing, [], $ing->toArray());
        return response()->json($ing, 201);
    }

    public function updateIngredient(Request $request, Ingredient $ingredient)
    {
        $d = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'unit' => 'sometimes|nullable|string|max:30',
            'stock_qty' => 'sometimes|numeric|min:0',
            'low_stock_threshold' => 'sometimes|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $old = $ingredient->toArray();
        $ingredient->update($d);
        $this->audit->log('ingredient_update', $ingredient, $old, $ingredient->toArray());
        return response()->json($ingredient);
    }

    public function lowStock()
    {
        return response()->json([
            'ingredients' => Ingredient::whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('is_active', true)->get(),
            'supplies' => Supply::whereColumn('stock_qty', '<=', 'low_stock_threshold')->where('is_active', true)->get(),
        ]);
    }

    /* ---------- Supplies ---------- */
    public function supplies()
    {
        return response()->json(['supplies' => Supply::orderBy('name')->get()]);
    }

    public function storeSupply(Request $request)
    {
        $d = $request->validate([
            'name' => 'required|string|max:120',
            'unit' => 'nullable|string|max:30',
            'stock_qty' => 'nullable|numeric|min:0',
            'low_stock_threshold' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);
        $supply = Supply::create($d);
        $this->audit->log('supply_create', $supply, [], $supply->toArray());
        return response()->json($supply, 201);
    }

    public function updateSupply(Request $request, Supply $supply)
    {
        $d = $request->validate([
            'name' => 'sometimes|required|string|max:120',
            'unit' => 'sometimes|nullable|string|max:30',
            'stock_qty' => 'sometimes|numeric|min:0',
            'low_stock_threshold' => 'sometimes|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);
        $old = $supply->toArray();
        $supply->update($d);
        $this->audit->log('supply_update', $supply, $old, $supply->toArray());
        return response()->json($supply);
    }

    /* ---------- Recipes ---------- */
    public function recipes(Request $request)
    {
        $productId = $request->input('product_id');
        $query = Recipe::with(['ingredient:id,name,unit', 'product:id,name']);
        if ($productId) $query->where('product_id', $productId);
        return response()->json(['recipes' => $query->get()]);
    }

    public function storeRecipe(Request $request)
    {
        $d = $request->validate([
            'product_id' => 'required|exists:products,id',
            'ingredient_id' => 'required|exists:ingredients,id',
            'quantity' => 'required|numeric|min:0',
            'unit' => 'nullable|string|max:30',
        ]);
        $recipe = Recipe::updateOrCreate(
            ['product_id' => $d['product_id'], 'ingredient_id' => $d['ingredient_id']],
            ['quantity' => $d['quantity'], 'unit' => $d['unit'] ?? null]
        );
        $this->audit->log('recipe_update', $recipe, [], $recipe->toArray());
        return response()->json($recipe, 201);
    }

    public function destroyRecipe(Recipe $recipe)
    {
        $old = $recipe->toArray();
        $recipe->delete();
        $this->audit->log('recipe_delete', $recipe, $old, []);
        return response()->json(['ok' => true]);
    }

    /* ---------- Stock adjustments ---------- */
    public function adjustStock(Request $request)
    {
        $d = $request->validate([
            'item_type' => 'required|in:ingredient,supply',
            'item_id' => 'required|integer',
            'type' => 'required|in:in,out,adjust',
            'quantity' => 'required|numeric',
            'reason' => 'nullable|string|max:200',
        ]);

        DB::transaction(function () use ($d, $request) {
            $model = $d['item_type'] === 'ingredient' ? Ingredient::findOrFail($d['item_id']) : Supply::findOrFail($d['item_id']);
            $oldQty = $model->stock_qty;
            if ($d['type'] === 'in') {
                $model->increment('stock_qty', $d['quantity']);
            } elseif ($d['type'] === 'out') {
                $model->decrement('stock_qty', $d['quantity']);
            } else {
                $model->update(['stock_qty' => $d['quantity']]);
            }
            StockAdjustment::create([
                'item_type' => $d['item_type'],
                'item_id' => $d['item_id'],
                'user_id' => $request->user()->id,
                'type' => $d['type'],
                'quantity' => $d['quantity'],
                'reason' => $d['reason'] ?? null,
                'reference' => 'Stock adjustment',
            ]);
            $this->audit->log('stock_adjustment', $model, ['stock_qty' => $oldQty], ['stock_qty' => $model->stock_qty], $d['reason'] ?? null);
        });

        return response()->json(['ok' => true], 201);
    }

    public function adjustments(Request $request)
    {
        $query = StockAdjustment::with('user:id,name')->latest();
        if ($request->filled('item_type')) $query->where('item_type', $request->item_type);
        return response()->json(['adjustments' => $query->paginate(50)]);
    }
}
