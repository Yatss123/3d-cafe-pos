<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder; use App\Models\{User,Category,Product,ProductSize,ProductModifier}; use Illuminate\Support\Facades\Hash;
class DatabaseSeeder extends Seeder { public function run():void {
$admin=User::firstOrCreate(['email'=>'admin@3dcafe.local'],['name'=>'3D Cafe Admin','password'=>Hash::make('ChangeMe123!')]); $admin->forceFill(['role'=>'admin','email_verified_at'=>now(),'is_active'=>true])->save();
$emp=User::firstOrCreate(['email'=>'cashier@3dcafe.local'],['name'=>'Sample Cashier','password'=>Hash::make('Cashier123!')]); $emp->forceFill(['role'=>'cashier','email_verified_at'=>now(),'is_active'=>true])->save();
$menu=['Coffee'=>[['Americano',110],['Cafe Latte',125],['Spanish Latte',135],['Mocha',135],['White Mocha',135],['Salted Caramel',145],['Caramel Macchiato',145],['French Vanilla',145]],'Matcha'=>[['Matcha',145],['Dirty Matcha',155],['Strawberry Matcha',165],['Sea Salt Matcha',165]],'Frappe'=>[['Java Chip Frappe',165]],'Food'=>[['Tuna Sisig',135]]];
foreach($menu as $cat=>$items){$c=Category::firstOrCreate(['name'=>$cat]);foreach($items as [$name,$price]){
    $p=Product::firstOrCreate(['name'=>$name],['category_id'=>$c->id,'price'=>$price,'track_stock'=>false,'is_available'=>true]);
    // Sizes: 16oz base, 18oz +10, 22oz +20 (drinks only; Food gets a single size)
    if($cat==='Food'){
        ProductSize::firstOrCreate(['product_id'=>$p->id,'name'=>'Regular'],['label'=>'Regular','price'=>$price,'sort_order'=>1]);
    }else{
        ProductSize::firstOrCreate(['product_id'=>$p->id,'name'=>'16oz'],['label'=>'16 oz','price'=>$price,'sort_order'=>1]);
        ProductSize::firstOrCreate(['product_id'=>$p->id,'name'=>'18oz'],['label'=>'18 oz','price'=>$price+10,'sort_order'=>2]);
        ProductSize::firstOrCreate(['product_id'=>$p->id,'name'=>'22oz'],['label'=>'22 oz','price'=>$price+20,'sort_order'=>3]);
    }
    // Modifiers
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'Extra Shot'],['price'=>25,'kind'=>'addon','sort_order'=>1]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'Whipped Cream'],['price'=>20,'kind'=>'addon','sort_order'=>2]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'Less Sugar'],['price'=>0,'kind'=>'sugar','sort_order'=>3]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'Half Sugar'],['price'=>0,'kind'=>'sugar','sort_order'=>4]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'No Sugar'],['price'=>0,'kind'=>'sugar','sort_order'=>5]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'Less Ice'],['price'=>0,'kind'=>'ice','sort_order'=>6]);
    ProductModifier::firstOrCreate(['product_id'=>$p->id,'name'=>'No Ice'],['price'=>0,'kind'=>'ice','sort_order'=>7]);
}}
} }
