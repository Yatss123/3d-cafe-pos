<?php
namespace App\Http\Controllers;
use App\Models\{Category,Product,ProductSize,ProductModifier,PosOrder,PosOrderItem,Expense,PrinterConfig,SyncLog,Recipe};
use App\Services\AuditService;
use App\Services\CashRegisterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;

class PosApiController extends Controller {

    public function __construct(private AuditService $audit, private CashRegisterService $cashService) {}


    /* ---------- Menu bootstrap ---------- */
    public function bootstrap(){
        $products = Product::where('is_available',true)
            ->with(['category:id,name','sizes','modifiers'])
            ->orderBy('name')
            ->get();
        return response()->json([
            'categories' => Category::where('is_active',true)->orderBy('sort_order')->get(),
            'products' => $products,
            'server_time' => now()->toIso8601String(),
        ]);
    }

    /* ---------- Order creation (idempotent by uuid) ---------- */
    public function storeOrder(Request $request){
        $data = $request->validate([
            'uuid' => ['required','uuid'],
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.001|max:999',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.size_id' => 'nullable|integer|exists:product_sizes,id',
            'items.*.customization' => 'nullable|array',
            'payment_method' => ['required',Rule::in(['cash','gcash','other'])],
            'amount_tendered' => 'required|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'note' => 'nullable|string|max:500',
            'ordered_at' => 'nullable|date',
        ]);

        $existing = PosOrder::where('uuid',$data['uuid'])->first();
        if($existing){
            $this->logSync($request, $data['uuid'], 'duplicate', 0, null);
            return response()->json(['message'=>'Already synced','order'=>$existing->load('items'),'duplicate'=>true]);
        }

        try {
            $order = DB::transaction(function() use($data,$request){
                $ids = collect($data['items'])->pluck('product_id')->unique()->sort()->values();
                $products = Product::whereIn('id',$ids)->lockForUpdate()->get()->keyBy('id');
                $subtotal = 0; $lines = [];
                foreach($data['items'] as $item){
                    $p = $products[$item['product_id']]; $qty = (float)$item['quantity'];
                    if(!$p->is_available) abort(422,"{$p->name} is unavailable.");
                    if($p->track_stock && (float)$p->stock_qty < $qty) abort(422,"Insufficient stock for {$p->name}.");

                    // Resolve size price
                    $sizePrice = (float)$p->price;
                    $sizeLabel = null;
                    if(!empty($item['size_id'])){
                        $size = ProductSize::find($item['size_id']);
                        if($size && $size->product_id == $p->id){ $sizePrice = (float)$size->price; $sizeLabel = $size->label ?: $size->name; }
                    }

                    // Modifier prices
                    $modPrice = 0;
                    $custom = $item['customization'] ?? [];
                    if(!empty($custom['addons']) && is_array($custom['addons'])){
                        $modIds = collect($custom['addons'])->pluck('id')->filter()->values();
                        if($modIds->isNotEmpty()){
                            $mods = ProductModifier::whereIn('id',$modIds)->get()->keyBy('id');
                            foreach($custom['addons'] as $a){
                                if(isset($a['id']) && $mods->has($a['id'])) $modPrice += (float)$mods[$a['id']]->price;
                            }
                        }
                    }

                    $unitPrice = $sizePrice + $modPrice;
                    if(abs($unitPrice-(float)$item['unit_price']) > 0.009){
                        abort(409,"Price changed for {$p->name}. Refresh the menu and resolve this offline order.");
                    }
                    $line = round($unitPrice*$qty,2); $subtotal += $line;
                    $lines[] = [$p,$qty,$unitPrice,$line,$custom,$sizeLabel];
                }
                $discount = min((float)($data['discount']??0),$subtotal);
                $total = round($subtotal-$discount,2);
                $tender = (float)$data['amount_tendered'];
                if($data['payment_method']==='cash' && $tender < $total) abort(422,'Cash tendered is less than the total.');
                if($data['payment_method']!=='cash') $tender = $total;

                $orderedAt = !empty($data['ordered_at']) ? \Carbon\Carbon::parse($data['ordered_at']) : now();
                $register = app(\App\Services\CashRegisterService::class)->ensureSession($request->user());
                $order = PosOrder::create([
                    'uuid'=>$data['uuid'],
                    'order_number'=>PosOrder::nextOrderNumber($orderedAt),
                    'user_id'=>$request->user()->id,
                    'cash_register_id'=>$register?->id,
                    'subtotal'=>$subtotal,'discount'=>$discount,'total'=>$total,
                    'payment_method'=>$data['payment_method'],'amount_tendered'=>$tender,
                    'change_due'=>max(0,$tender-$total),'status'=>'completed',
                    'note'=>$data['note']??null,'ordered_at'=>$orderedAt,'synced_at'=>now(),
                ]);
                foreach($lines as [$p,$qty,$unitPrice,$line,$custom,$sizeLabel]){
                    PosOrderItem::create([
                        'order_id'=>$order->id,'product_id'=>$p->id,'product_name'=>$p->name,
                        'quantity'=>$qty,'unit_price'=>$unitPrice,'line_total'=>$line,
                        'customization'=>array_merge($custom, $sizeLabel ? ['size'=>$sizeLabel] : []),
                    ]);
                    if($p->track_stock){
                        $p->decrement('stock_qty',$qty);
                        DB::table('inventory_movements')->insert([
                            'product_id'=>$p->id,'user_id'=>$request->user()->id,'movement_type'=>'sale',
                            'quantity'=>-$qty,'reference'=>'POS '.$order->id,'created_at'=>now(),'updated_at'=>now(),
                        ]);
                    }
                    // Recipe-based ingredient deduction
                    $recipes = Recipe::where('product_id', $p->id)->with('ingredient')->get();
                    foreach ($recipes as $recipe) {
                        if ($recipe->ingredient && $recipe->ingredient->is_active) {
                            $recipe->ingredient->decrement('stock_qty', $recipe->quantity * $qty);
                            DB::table('stock_adjustments')->insert([
                                'item_type'=>'ingredient','item_id'=>$recipe->ingredient_id,
                                'user_id'=>$request->user()->id,'type'=>'out',
                                'quantity'=>$recipe->quantity * $qty,
                                'reason'=>'Sale: '.$p->name,
                                'reference'=>'POS '.$order->id,
                                'created_at'=>now(),'updated_at'=>now(),
                            ]);
                        }
                    }
                }
                return $order;
            });
            $this->logSync($request, $data['uuid'], 'success', 1, null);
            $this->audit->log('order_create', $order, [], $order->toArray(), 'Order #'.$order->order_number);
            $session = $this->cashService->ensureSession($request->user());
            $this->cashService->recordCashSale($session, $request->user(), $order);
            return response()->json(['message'=>'Order synced','order'=>$order->load('items')],201);
        } catch (\Throwable $e) {
            $this->logSync($request, $data['uuid'], 'failed', 1, $e->getMessage());
            throw $e;
        }
    }

    /* ---------- Reports ---------- */
    public function report(string $period){
        abort_unless(in_array($period,['daily','weekly','monthly']), 404);
        $base = PosOrder::where('status','completed');
        if($period==='daily') $base->whereDate('created_at', today());
        elseif($period==='weekly') $base->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()]);
        else $base->whereYear('created_at', now()->year)->whereMonth('created_at', now()->month);

        return response()->json([
            'period' => $period,
            'orders' => (clone $base)->count(),
            'gross_sales' => (float)(clone $base)->sum('total'),
            'cash' => (float)(clone $base)->where('payment_method','cash')->sum('total'),
            'gcash' => (float)(clone $base)->where('payment_method','gcash')->sum('total'),
            'other' => (float)(clone $base)->where('payment_method','other')->sum('total'),
        ]);
    }

    /* ---------- Recent orders (for history / reprint) ---------- */
    public function recentOrders(Request $request){
        $orders = PosOrder::with('items')
            ->whereDate('created_at', today())
            ->orderByDesc('id')
            ->limit(50)
            ->get();
        return response()->json(['orders'=>$orders]);
    }

    /* ---------- Stickers (one per unit, qty-aware) ---------- */
    public function stickers(PosOrder $order){
        $order->load('items');
        $stickers = [];
        foreach($order->items as $item){
            $qty = max(1, (int)round((float)$item->quantity));
            for($i=0; $i<$qty; $i++) $stickers[] = ['item'=>$item, 'order'=>$order];
        }
        return response()->view('stickers.sheet', ['stickers'=>$stickers])->header('Content-Type','text/html');
    }

    /* ---------- Mark order items as printed ---------- */
    public function markPrinted(Request $r){
        $d = $r->validate(['item_ids'=>'required|array','item_ids.*'=>'integer|exists:pos_order_items,id']);
        PosOrderItem::whereIn('id',$d['item_ids'])->update(['printed_at'=>now()]);
        return response()->json(['ok'=>true,'updated'=>count($d['item_ids'])]);
    }

    /* ---------- Category CRUD (admin) ---------- */
    public function indexCategories(){ return response()->json(Category::orderBy('sort_order')->get()); }
    public function storeCategory(Request $r){
        $d=$r->validate(['name'=>'required|string|max:60|unique:categories,name','sort_order'=>'nullable|integer','is_active'=>'nullable|boolean']);
        return response()->json(Category::create($d),201);
    }
    public function updateCategory(Request $r, Category $category){
        $d=$r->validate(['name'=>'sometimes|required|string|max:60|unique:categories,name,'.$category->id,'sort_order'=>'nullable|integer','is_active'=>'nullable|boolean']);
        $category->update($d); return response()->json($category);
    }

    /* ---------- Printer config ---------- */
    public function getPrinter(Request $r){
        $cfg = PrinterConfig::where('user_id',$r->user()->id)->orWhere('is_default',true)->orderByDesc('is_default')->first();
        return response()->json($cfg ?: ['driver'=>'escpos','paper_width_mm'=>60,'paper_height_mm'=>40]);
    }
    public function savePrinter(Request $r){
        $d=$r->validate(['name'=>'nullable|string','device_id'=>'nullable|string','driver'=>'nullable|string|max:30','paper_width_mm'=>'nullable|integer|min:20','paper_height_mm'=>'nullable|integer|min:20','bridge_url'=>'nullable|url','is_default'=>'nullable|boolean']);
        $d['user_id']=$r->user()->id;
        $cfg = PrinterConfig::updateOrCreate(['user_id'=>$r->user()->id], $d);
        return response()->json($cfg);
    }

    /* ---------- Sync log ---------- */
    public function logSyncEvent(Request $r){
        $d=$r->validate(['order_uuid'=>'nullable|uuid','status'=>'required|in:success,failed,duplicate','attempts'=>'nullable|integer|min:1','error'=>'nullable|string']);
        $d['user_id']=$r->user()->id;
        SyncLog::create($d);
        return response()->json(['ok'=>true]);
    }

    /* ---------- Admin product + expense (existing, kept) ---------- */
    public function createProduct(Request $r){
        $d=$r->validate(['category_id'=>'nullable|exists:categories,id','name'=>'required|string|max:120','sku'=>'nullable|string|max:60|unique:products,sku','price'=>'required|numeric|min:0','stock_qty'=>'nullable|numeric|min:0','track_stock'=>'boolean','is_available'=>'boolean']);
        $product = Product::create($d);
        $this->audit->log('product_create', $product, [], $product->toArray(), 'Product #'.$product->id);
        return response()->json($product,201);
    }
    public function updateProduct(Request $r,Product $product){
        $d=$r->validate(['category_id'=>'nullable|exists:categories,id','name'=>'sometimes|required|string|max:120','sku'=>['nullable','string','max:60',Rule::unique('products','sku')->ignore($product->id)],'price'=>'sometimes|required|numeric|min:0','stock_qty'=>'sometimes|numeric|min:0','track_stock'=>'boolean','is_available'=>'boolean']);
        $old = $product->toArray();
        $product->update($d);
        $this->audit->log('product_update', $product, $old, $product->toArray(), 'Product #'.$product->id);
        return response()->json($product);
    }
    public function storeExpense(Request $r){
        $d=$r->validate(['description'=>'required|string|max:180','category'=>'nullable|string|max:80','amount'=>'required|numeric|min:0.01','spent_at'=>'required|date']);
        $expense = Expense::create($d+['user_id'=>$r->user()->id,'status'=>'active','payment_method'=>'cash']);
        $this->audit->log('expense_create', $expense, [], $expense->toArray(), 'Expense #'.$expense->id);
        $session = $this->cashService->ensureSession($r->user());
        $this->cashService->recordCashExpense($session, $r->user(), $expense);
        return response()->json($expense,201);
    }

    /* ---------- helpers ---------- */
    private function logSync(Request $r, string $uuid, string $status, int $attempts, ?string $error){
        try { SyncLog::create(['user_id'=>$r->user()->id,'order_uuid'=>$uuid,'status'=>$status,'attempts'=>$attempts,'error'=>$error]); } catch(\Throwable $e){}
    }
}
