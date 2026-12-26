<?php

namespace Tests\Feature;

use App\Models\GalleryImage;
use App\Models\GalleryImageType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class GalleryApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_edit_and_read_a_gallery_category(): void
    {
        Sanctum::actingAs($this->userWithRole('admin'));

        $created = $this->postJson('/api/v1/gallery/image-types', [
            'name' => 'Cabin Interiors',
            'description' => 'Elevator cabin gallery',
        ])->assertCreated()
            ->assertJsonPath('data.slug', 'cabin-interiors');

        $categoryId = $created->json('data.id');

        $this->patchJson("/api/v1/gallery/image-types/{$categoryId}", [
            'name' => 'Cabin Gallery',
            'slug' => 'cabin-gallery',
        ])->assertOk()
            ->assertJsonPath('data.name', 'Cabin Gallery')
            ->assertJsonPath('data.slug', 'cabin-gallery');

        $this->getJson('/api/v1/gallery/image-types')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'cabin-gallery');
    }

    public function test_non_admin_cannot_create_or_edit_gallery_categories(): void
    {
        Sanctum::actingAs($this->userWithRole('staff'));

        $this->postJson('/api/v1/gallery/image-types', ['name' => 'Cabins'])
            ->assertForbidden();

        $category = GalleryImageType::query()->create(['name' => 'Cabins', 'slug' => 'cabins']);

        $this->patchJson("/api/v1/gallery/image-types/{$category->id}", ['name' => 'New Cabins'])
            ->assertForbidden();
    }

    public function test_unauthenticated_gallery_mutations_return_json_401(): void
    {
        $this->postJson('/api/v1/gallery/images', [])
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_admin_can_upload_deactivate_and_delete_a_single_image(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->userWithRole('admin'));
        $category = GalleryImageType::query()->create(['name' => 'Cabins', 'slug' => 'cabins']);

        $uploaded = $this->post('/api/v1/gallery/images', [
            'image_type_id' => $category->id,
            'image' => $this->fakePngUpload('cabin.png'),
            'alt_text' => 'Modern cabin',
            'caption' => 'Cabin 1',
            'sort_order' => 3,
            'is_active' => 'true',
        ])->assertCreated()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.image_type.id', $category->id);

        $imageId = $uploaded->json('data.id');
        $path = $uploaded->json('data.path');
        Storage::disk('public')->assertExists($path);

        $this->getJson('/api/v1/gallery/images?image_type_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 1);

        $this->patchJson("/api/v1/gallery/images/{$imageId}/deactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->getJson('/api/v1/gallery/images?image_type_id='.$category->id)
            ->assertOk()
            ->assertJsonPath('meta.pagination.total', 0);

        $this->deleteJson("/api/v1/gallery/images/{$imageId}")->assertOk();
        $this->assertDatabaseMissing('gallery_images', ['id' => $imageId]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_deleting_a_category_deletes_its_image_records_and_files(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->userWithRole('admin'));
        $category = GalleryImageType::query()->create(['name' => 'Doors', 'slug' => 'doors']);
        $path = $this->fakePngUpload('door.png')->store('gallery-images', 'public');
        $image = GalleryImage::query()->create([
            'image_type_id' => $category->id,
            'path' => $path,
            'is_active' => true,
        ]);

        $this->deleteJson("/api/v1/gallery/image-types/{$category->id}")->assertOk();

        $this->assertDatabaseMissing('gallery_image_types', ['id' => $category->id]);
        $this->assertDatabaseMissing('gallery_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($path);
    }

    private function userWithRole(string $slug): User
    {
        $role = Role::query()->create([
            'name' => ucfirst($slug),
            'slug' => $slug,
        ]);

        return User::query()->create([
            'role_id' => $role->id,
            'name' => 'Gallery Test User',
            'email' => $slug.'@example.test',
            'password' => 'test-password',
        ]);
    }

    private function fakePngUpload(string $name): UploadedFile
    {
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');

        return UploadedFile::fake()->createWithContent($name, $content);
    }
}
