<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string, string}> */
    public static function adminOnlyPages(): array
    {
        return [
            'dashboard' => ['GET', '/dashboard'],
            'users index' => ['GET', '/users'],
            'users create' => ['GET', '/users/create'],
            'user edit' => ['GET', '/users/{user}/edit'],
            'product create' => ['GET', '/products/create'],
            'product show' => ['GET', '/products/{product}'],
            'product edit' => ['GET', '/products/{product}/edit'],
            'customers index' => ['GET', '/customers'],
            'customer create' => ['GET', '/customers/create'],
            'customer show' => ['GET', '/customers/{customer}'],
            'customer edit' => ['GET', '/customers/{customer}/edit'],
            'suppliers index' => ['GET', '/suppliers'],
            'supplier create' => ['GET', '/suppliers/create'],
            'supplier edit' => ['GET', '/suppliers/{supplier}/edit'],
            'purchases index' => ['GET', '/purchases'],
            'purchase create' => ['GET', '/purchases/create'],
            'purchase show' => ['GET', '/purchases/{purchase}'],
            'input vat report' => ['GET', '/reports/input-vat'],
            'adjust form' => ['GET', '/products/{product}/adjust'],
            'low stock' => ['GET', '/stock/low'],
            'minimum stock settings' => ['GET', '/stock/minimum'],
            'product analysis' => ['GET', '/reports/products'],
            'categories index' => ['GET', '/categories'],
            'category create' => ['GET', '/categories/create'],
            'category edit' => ['GET', '/categories/{category}/edit'],
            'payables index' => ['GET', '/payables'],
            'payables supplier' => ['GET', '/payables/{supplier}'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function adminOnlyActions(): array
    {
        return [
            'store user' => ['POST', '/users'],
            'update user' => ['PUT', '/users/{user}'],
            'store product' => ['POST', '/products'],
            'update product' => ['PUT', '/products/{product}'],
            'store customer' => ['POST', '/customers'],
            'update customer' => ['PUT', '/customers/{customer}'],
            'store supplier' => ['POST', '/suppliers'],
            'update supplier' => ['PUT', '/suppliers/{supplier}'],
            'store purchase' => ['POST', '/purchases'],
            'cancel purchase' => ['POST', '/purchases/{purchase}/cancel'],
            'pay supplier' => ['POST', '/purchases/{purchase}/payments'],
            'update minimum stock' => ['PUT', '/stock/minimum'],
            'store category' => ['POST', '/categories'],
            'update category' => ['PUT', '/categories/{category}'],
            'adjust' => ['POST', '/products/{product}/adjust'],
            'update selling price' => ['PUT', '/products/{product}/selling-price'],
            'void sale' => ['POST', '/sales/{sale}/void'],
        ];
    }

    #[DataProvider('adminOnlyPages')]
    public function test_admin_can_open_admin_pages(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->call($method, $this->fill($uri))
            ->assertOk();
    }

    #[DataProvider('adminOnlyPages')]
    public function test_cashier_gets_403_on_admin_pages(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->call($method, $this->fill($uri))
            ->assertForbidden();
    }

    #[DataProvider('adminOnlyActions')]
    public function test_cashier_gets_403_on_admin_actions(string $method, string $uri): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->call($method, $this->fill($uri), ['quantity' => 1, 'name' => 'x'])
            ->assertForbidden();
    }

    /** @return array<string, array{string}> */
    public static function sharedPages(): array
    {
        return [
            'pos' => ['/pos'],
            'products index' => ['/products'],
            'sales index' => ['/sales'],
        ];
    }

    #[DataProvider('sharedPages')]
    public function test_both_roles_can_open_shared_pages(string $uri): void
    {
        $this->actingAs(User::factory()->admin()->create())->get($uri)->assertOk();
        $this->actingAs(User::factory()->cashier()->create())->get($uri)->assertOk();
    }

    public function test_cashier_sees_products_read_only(): void
    {
        Product::factory()->create(['name' => 'Teh Botol']);

        $this->actingAs(User::factory()->cashier()->create())
            ->get('/products')
            ->assertOk()
            ->assertSee('Teh Botol')
            ->assertDontSee('Tambah produk')
            ->assertDontSee('Barang masuk');
    }

    public function test_cashier_menu_hides_admin_items(): void
    {
        $this->actingAs(User::factory()->cashier()->create())
            ->get('/pos')
            ->assertDontSee('Pengguna')
            ->assertDontSee('Supplier')
            ->assertDontSee('href="'.route('customers.index').'"', false)
            ->assertDontSee('PPN Masukan');
    }

    private function fill(string $uri): string
    {
        $replacements = [];

        if (str_contains($uri, '{user}')) {
            $replacements['{user}'] = User::factory()->create()->id;
        }
        if (str_contains($uri, '{product}')) {
            $replacements['{product}'] = Product::factory()->create()->id;
        }
        if (str_contains($uri, '{customer}')) {
            $replacements['{customer}'] = Customer::factory()->create()->id;
        }
        if (str_contains($uri, '{category}')) {
            $replacements['{category}'] = Category::firstOrFail()->id;
        }
        if (str_contains($uri, '{supplier}')) {
            $replacements['{supplier}'] = Supplier::factory()->create()->id;
        }
        if (str_contains($uri, '{purchase}')) {
            $replacements['{purchase}'] = app(PurchaseService::class)->create([
                'supplier_id' => Supplier::factory()->create()->id,
                'invoice_number' => 'F-1',
                'invoice_date' => now()->toDateString(),
                'tax_mode' => 'exclusive',
                'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1, 'unit_price' => 1000]],
            ], User::factory()->admin()->create())->id;
        }
        if (str_contains($uri, '{sale}')) {
            $replacements['{sale}'] = Sale::create([
                'user_id' => User::factory()->create()->id,
                'total' => 0, 'paid' => 0, 'change' => 0,
            ])->id;
        }

        return strtr($uri, $replacements);
    }
}
