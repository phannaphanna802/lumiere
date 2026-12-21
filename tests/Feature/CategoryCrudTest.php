<?php

namespace Tests\Feature;

use App\Models\Category;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CategoryCrudTest extends TestCase
{
    public function test_an_admin_can_create_a_category_with_an_image(): void
    {
        Storage::fake('public');

        $this->actingAs($this->staff('admin'))->post('/admin/categories', [
            'name' => 'Body Care', 'description' => 'For the body.', 'is_active' => '1', 'sort_order' => 3,
            'image' => UploadedFile::fake()->image('body.jpg', 600, 800),
        ])->assertRedirect('/admin/categories')->assertSessionHasNoErrors();

        $category = Category::where('slug', 'body-care')->firstOrFail();
        $this->assertTrue($category->is_active);
        $this->assertSame(3, $category->sort_order);
        Storage::disk('public')->assertExists($category->image);
    }

    public function test_category_input_is_validated(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/categories', ['name' => ''])->assertSessionHasErrors('name');
        $this->actingAs($admin)->post('/admin/categories', [
            'name' => 'Docs', 'image' => UploadedFile::fake()->create('notes.pdf', 20, 'application/pdf'),
        ])->assertSessionHasErrors('image');

        $this->assertSame(0, Category::count());
    }

    public function test_slugs_stay_unique(): void
    {
        $admin = $this->staff('admin');

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Serums', 'is_active' => '1']);
        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Serums', 'is_active' => '1']);

        $this->assertEqualsCanonicalizing(['serums', 'serums-2'], Category::pluck('slug')->all());
    }

    public function test_an_admin_can_update_and_hide_a_category(): void
    {
        $admin = $this->staff('admin');
        $category = $this->category(['name' => 'Masks', 'slug' => 'masks']);
        $this->product(attributes: ['category_id' => $category->id, 'name' => 'Clay Mask']);

        $this->get('/shop?category=masks')->assertOk()->assertSee('Clay Mask');

        $this->actingAs($admin)->put("/admin/categories/{$category->id}", ['name' => 'Face Masks', 'slug' => 'masks', 'is_active' => '0'])
            ->assertRedirect('/admin/categories')->assertSessionHasNoErrors();

        $category->refresh();
        $this->assertSame('Face Masks', $category->name);
        $this->assertFalse($category->is_active);
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $admin = $this->staff('admin');
        $category = $this->category();
        $this->product(attributes: ['category_id' => $category->id]);

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")->assertSessionHas('error');
        $this->assertNotSoftDeleted($category);
    }

    public function test_an_empty_category_can_be_deleted(): void
    {
        $category = $this->category();

        $this->actingAs($this->staff('admin'))->delete("/admin/categories/{$category->id}")->assertSessionHas('success');
        $this->assertSoftDeleted($category);
    }
}
