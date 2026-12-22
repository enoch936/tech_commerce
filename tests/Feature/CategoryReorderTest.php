<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class CategoryReorderTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_admin_can_reorder_categories(): void
    {
        $first = $this->category(['sort_order' => 0]);
        $second = $this->category(['sort_order' => 1]);

        $this->actingAs($this->admin())
            ->patchJson(route('admin.categories.reorder'), ['order' => [$second->id, $first->id]])
            ->assertRedirect();

        $this->assertSame(0, (int) Category::findOrFail($second->id)->sort_order);
        $this->assertSame(1, (int) Category::findOrFail($first->id)->sort_order);
    }
}
