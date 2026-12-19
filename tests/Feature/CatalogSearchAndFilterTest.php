<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSearchAndFilterTest extends TestCase
{
    use RefreshDatabase;

    private function seedCatalog(): array
    {
        $catPen    = Category::create(['name' => 'But viet', 'slug' => 'but-viet', 'status' => 'active']);
        $catBag    = Category::create(['name' => 'Balo tui', 'slug' => 'balo-tui', 'status' => 'active']);
        $catHidden = Category::create(['name' => 'Danh muc an', 'slug' => 'danh-muc-an', 'status' => 'inactive']);

        Product::create([
            'category_id' => $catPen->id,
            'name'        => 'But bi Thien Long',
            'slug'        => 'but-bi-thien-long',
            'brand'       => 'Thien Long',
            'price'       => 10000,
            'sale_price'  => 8000,
            'stock'       => 20,
            'status'      => 'active',
        ]);
        Product::create([
            'category_id' => $catPen->id,
            'name'        => 'Hop but Muji',
            'slug'        => 'hop-but-muji',
            'brand'       => 'Muji',
            'price'       => 45000,
            'stock'       => 0,
            'status'      => 'active',
        ]);
        Product::create([
            'category_id' => $catPen->id,
            'name'        => 'But chi Campus',
            'slug'        => 'but-chi-campus',
            'brand'       => '', // brand rỗng không được xuất hiện trong facets
            'price'       => 12000,
            'stock'       => 10,
            'status'      => 'active',
        ]);
        Product::create([
            'category_id' => $catBag->id,
            'name'        => 'Balo laptop Simplecarry',
            'slug'        => 'balo-laptop-simplecarry',
            'brand'       => 'Simplecarry',
            'price'       => 450000,
            'stock'       => 5,
            'status'      => 'active',
        ]);
        Product::create([
            'category_id' => $catBag->id,
            'name'        => 'Tui tote Muji',
            'slug'        => 'tui-tote-muji',
            'brand'       => 'Muji',
            'price'       => 150000,
            'stock'       => 12,
            'status'      => 'active',
        ]);
        // Không được lọt vào gợi ý / facets
        Product::create([
            'category_id' => $catPen->id,
            'name'        => 'But an inactive',
            'slug'        => 'but-an-inactive',
            'brand'       => 'GhostBrand',
            'price'       => 99000,
            'stock'       => 10,
            'status'      => 'inactive',
        ]);
        Product::create([
            'category_id' => $catHidden->id,
            'name'        => 'But trong danh muc an',
            'slug'        => 'but-trong-danh-muc-an',
            'brand'       => 'HiddenCatBrand',
            'price'       => 99000,
            'stock'       => 10,
            'status'      => 'active',
        ]);

        // Thêm 5 sản phẩm nữa để test giới hạn tối đa 6 kết quả
        for ($i = 1; $i <= 5; $i++) {
            Product::create([
                'category_id' => $catPen->id,
                'name'        => "But gel demo {$i}",
                'slug'        => "but-gel-demo-{$i}",
                'brand'       => 'Thien Long',
                'price'       => 15000 + $i * 1000,
                'stock'       => 15,
                'status'      => 'active',
            ]);
        }

        return compact('catPen', 'catBag', 'catHidden');
    }

    public function test_suggest_endpoint_ranks_prefix_limits_6_and_excludes_inactive(): void
    {
        $this->seedCatalog();

        // q rỗng -> trả rỗng
        $this->getJson(route('products.suggest', ['q' => '   ']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.total', 0)
            ->assertJsonCount(0, 'data.items');

        // Tìm "but": có > 6 SP khả dụng, ưu tiên bắt đầu bằng "But..." trước "Hop but Muji"
        $res = $this->getJson(route('products.suggest', ['q' => 'but']))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(6, 'data.items');

        $items = $res->json('data.items');
        $names = array_column($items, 'name');
        $this->assertGreaterThan(6, $res->json('data.total'));
        $this->assertStringStartsWith('But', $names[0]);
        $this->assertNotContains('But an inactive', $names);
        $this->assertNotContains('But trong danh muc an', $names);

        // Escape LIKE wildcard % và _
        $this->getJson(route('products.suggest', ['q' => '%']))
            ->assertOk()
            ->assertJsonPath('data.total', 0);
        $this->getJson(route('products.suggest', ['q' => '_']))
            ->assertOk()
            ->assertJsonPath('data.total', 0);
    }

    public function test_suggest_endpoint_supports_category_and_brand_scoping_with_global_total(): void
    {
        $this->seedCatalog();

        $res = $this->getJson(route('products.suggest', [
            'q'        => 'Muji',
            'category' => 'balo-tui',
        ]))
            ->assertOk()
            ->assertJsonPath('data.filtered', true)
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.global_total', 2);

        $this->assertSame('Tui tote Muji', $res->json('data.items.0.name'));
    }

    public function test_catalog_cross_filters_category_and_brand_bidirectionally(): void
    {
        $this->seedCatalog();

        // Chọn Danh mục but-viet -> Hãng chỉ còn Muji, Thien Long (không có Simplecarry, GhostBrand, HiddenCatBrand, rỗng)
        $resCat = $this->get(route('products.index', ['category' => 'but-viet']))
            ->assertOk()
            ->assertViewHas('brands', function ($brands) {
                return $brands->values()->all() === ['Muji', 'Thien Long'];
            });

        // Không còn tự mở #headerSearchBar trên trang /products?q=...
        $resQuery = $this->get(route('products.index', ['q' => 'But']))
            ->assertOk();
        $this->assertStringNotContainsString('id="headerSearchBar"', str_replace('class="collapse " id="headerSearchBar"', '', $resQuery->getContent()));
        $this->assertStringContainsString('class="collapse " id="headerSearchBar"', $resQuery->getContent());

        // Chọn Hãng Simplecarry -> Danh mục chỉ còn Balo tui
        $this->get(route('products.index', ['brand' => 'Simplecarry']))
            ->assertOk()
            ->assertViewHas('categories', function ($categories) {
                return $categories->pluck('slug')->all() === ['balo-tui'];
            });

        // Chọn Hãng Muji -> có ở cả 2 danh mục
        $this->get(route('products.index', ['brand' => 'Muji']))
            ->assertOk()
            ->assertViewHas('categories', function ($categories) {
                $slugs = $categories->pluck('slug')->all();
                sort($slugs);
                return $slugs === ['balo-tui', 'but-viet'];
            });

        // AJAX trả partial _grid kèm data-facets và Vary: X-Requested-With
        $ajaxRes = $this->get(route('products.index', ['category' => 'balo-tui']), [
            'X-Requested-With' => 'XMLHttpRequest',
        ])
            ->assertOk()
            ->assertHeader('Vary', 'X-Requested-With');

        $this->assertStringContainsString('data-facets=', $ajaxRes->getContent());
        $this->assertStringContainsString('data-drawer-count="1"', $ajaxRes->getContent());
        $this->assertStringContainsString('SALE -20%', $resCat->getContent());
    }
}
