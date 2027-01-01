<?php
/*This is a livewire backend component used for rendering products with ACTIVE discount.
- Products are sorted by from the highest to lowest discount %.
-It uses mount method that incorporates Carbon library for date manipulation in Laravel.
- It allows users to add discounted items the wishlist.
*/

namespace App\Livewire;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use App\Models\Price;
use App\Models\Wishlist;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class ShowDiscountedProducts extends Component
{
    public Carbon $currentDate;
    public string $sortinator = "discount";
    public array $wishListArray = [""];
    public array $wishListSuccess = [];
    public array $wishListFailed = [];
    public array $authErrorMessage = [];


    public function mount(): void
    {
        if (auth()->user()) {
            $wishListProduct =  session("wishListProduct");
            foreach ($wishListProduct as $wishlistItem) {
                $this->wishListArray[] = $wishlistItem->product_id;
            }
        }
        $this->currentDate = Carbon::today();
    }


    //Adding item to wishlist
    public function wishListItem(int $parameter): void
    {

        if (auth()->user()) {
            Gate::authorize('create', Wishlist::class);
            DB::beginTransaction();
            try {
                $product = Product::find($parameter);
                $price = Price::where("product_id", $parameter)->first();
                $product->users()->attach(auth()->user()->id, ["price_when_added" => $price->price]);
                DB::commit();
                $this->wishListArray[] = $parameter;
                $this->wishListSuccess[$parameter] = "Proizvod je dodan na listu želja";
            } catch (\Exception $e) {
                Log::error('Error occurred: ' . $e->getMessage());
                $this->wishListFailed[$parameter] = "Proizvod se već nalazi na listi želja.";
            }
        } else {

            $this->authErrorMessage[$parameter] = true;
        }
    }


    public function render()
    {
        $latestPrices = DB::table('prices as p')
            ->whereNull('p.deleted_at')
            ->whereRaw('p.id = (
        SELECT p2.id
        FROM prices p2
        WHERE p2.product_id = p.product_id
        AND p2.deleted_at IS NULL
        ORDER BY p2.created_at DESC, p2.id DESC
        LIMIT 1
    )')
            ->where(function ($query) {
                $query->where(function ($q) {
                    $q->whereDate('p.end_date', '>=', Carbon::now())
                        ->whereDate('p.start_date', '<=', Carbon::now());
                })
                    ->orWhere('p.is_discount_unlimited', true);
            });

        $discountedProducts = Product::with(
            'prices',
            'images',
            'colors',
            'tags',
            'genders',
            'materials',
            'colorsVariant',
            'sizesVariant'
        )
            ->joinSub($latestPrices, 'latest_prices', function ($join) {
                $join->on('latest_prices.product_id', '=', 'products.id');
            })
            ->join("products_genders", "products_genders.product_id", "=", "products.id")
            ->join("category_genders", "products_genders.category_gender_id", "=", "category_genders.id")
            ->select(
                'products.*',
                'latest_prices.price',
                'latest_prices.end_date',
                'latest_prices.discount'
            )
            ->orderBy($this->sortinator, 'desc')
            ->limit(5)
            ->get();
        return view('livewire.show-discounted-products', ["discountedProducts" => $discountedProducts]);
    }
}
