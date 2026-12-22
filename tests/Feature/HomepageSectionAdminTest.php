<?php

namespace Tests\Feature;

use App\Models\HomepageSection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCommerceData;
use Tests\TestCase;

class HomepageSectionAdminTest extends TestCase
{
    use CreatesCommerceData;
    use RefreshDatabase;

    public function test_edit_form_serializes_array_content_and_uses_valid_section_fields(): void
    {
        $admin = $this->admin();
        $section = HomepageSection::query()->create([
            'key' => 'fleet',
            'title' => 'Featured machines',
            'subtitle' => 'Our selection',
            'content' => ['headline' => 'Built to work', 'items' => [['name' => 'Laptop']]],
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.homepage-sections.edit', $section));

        $response->assertOk()
            ->assertSee('name="key"', false)
            ->assertSee('name="subtitle"', false)
            ->assertSee('&quot;headline&quot;', false)
            ->assertSee('&quot;Built to work&quot;', false);
    }
}
