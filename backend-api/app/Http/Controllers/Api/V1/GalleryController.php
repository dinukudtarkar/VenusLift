<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreGalleryImageRequest;
use App\Http\Requests\Api\V1\StoreGalleryImageTypeRequest;
use App\Http\Requests\Api\V1\UpdateGalleryImageTypeRequest;
use App\Http\Resources\Api\V1\GalleryImageResource;
use App\Http\Resources\Api\V1\GalleryImageTypeResource;
use App\Models\GalleryImage;
use App\Models\GalleryImageType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Gallery', description: 'Manage gallery image types and images')]
class GalleryController extends Controller
{
    #[OA\Get(path: '/api/v1/gallery/image-types', summary: 'List gallery image categories', tags: ['Gallery'], responses: [new OA\Response(response: 200, description: 'Gallery image categories')])]
    public function indexTypes(): JsonResponse
    {
        $types = GalleryImageType::query()
            ->withCount(['images' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return api_success(GalleryImageTypeResource::collection($types)->resolve(), 'Gallery categories retrieved successfully.');
    }

    #[OA\Get(path: '/api/v1/gallery/image-types/{galleryImageType}', summary: 'Get a gallery category with its active images', tags: ['Gallery'], parameters: [new OA\Parameter(name: 'galleryImageType', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Gallery category and images'), new OA\Response(response: 404, description: 'Category not found')])]
    public function showType(GalleryImageType $galleryImageType): JsonResponse
    {
        $galleryImageType->load(['images' => fn ($query) => $query->where('is_active', true)->orderBy('sort_order')->orderBy('id')]);

        return api_success(GalleryImageTypeResource::make($galleryImageType)->resolve(), 'Gallery category retrieved successfully.');
    }

    #[OA\Get(path: '/api/v1/gallery/images', summary: 'List active gallery images', tags: ['Gallery'], parameters: [new OA\Parameter(name: 'image_type_id', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100))], responses: [new OA\Response(response: 200, description: 'Paginated gallery images')])]
    public function indexImages(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 20), 1), 100);
        $images = GalleryImage::query()
            ->with('imageType')
            ->where('is_active', true)
            ->when($request->filled('image_type_id'), fn ($query) => $query->where('image_type_id', $request->integer('image_type_id')))
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate($perPage);

        return api_success(
            GalleryImageResource::collection($images->getCollection())->resolve(),
            'Gallery images retrieved successfully.',
            meta: ['pagination' => [
                'current_page' => $images->currentPage(),
                'last_page' => $images->lastPage(),
                'per_page' => $images->perPage(),
                'total' => $images->total(),
            ]],
        );
    }

    #[OA\Post(path: '/api/v1/gallery/image-types', summary: 'Create a gallery image type', tags: ['Gallery'], security: [['bearerAuth' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name'], properties: [new OA\Property(property: 'name', type: 'string', maxLength: 100), new OA\Property(property: 'slug', type: 'string', nullable: true, maxLength: 120), new OA\Property(property: 'description', type: 'string', nullable: true)])), responses: [new OA\Response(response: 201, description: 'Gallery image type created'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required')])]
    public function storeType(StoreGalleryImageTypeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $type = GalleryImageType::query()->create($data);

        return api_success(GalleryImageTypeResource::make($type)->resolve(), 'Gallery image type created successfully.', 201);
    }

    #[OA\Patch(path: '/api/v1/gallery/image-types/{galleryImageType}', summary: 'Edit a gallery category', tags: ['Gallery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'galleryImageType', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'name', type: 'string', maxLength: 100), new OA\Property(property: 'slug', type: 'string', maxLength: 120), new OA\Property(property: 'description', type: 'string', nullable: true)])), responses: [new OA\Response(response: 200, description: 'Gallery category updated'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required'), new OA\Response(response: 404, description: 'Category not found')])]
    public function updateType(UpdateGalleryImageTypeRequest $request, GalleryImageType $galleryImageType): JsonResponse
    {
        $galleryImageType->update($request->validated());

        return api_success(GalleryImageTypeResource::make($galleryImageType->refresh()), 'Gallery category updated successfully.');
    }

    #[OA\Delete(path: '/api/v1/gallery/image-types/{galleryImageType}', summary: 'Delete a gallery category and its images', tags: ['Gallery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'galleryImageType', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Category and its images deleted'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required'), new OA\Response(response: 404, description: 'Category not found')])]
    public function destroyType(GalleryImageType $galleryImageType): JsonResponse
    {
        $paths = $galleryImageType->images()->pluck('path')->all();

        DB::transaction(fn () => $galleryImageType->delete());
        Storage::disk('public')->delete($paths);

        return api_success(null, 'Gallery category and its images deleted successfully.');
    }

    #[OA\Post(path: '/api/v1/gallery/images', summary: 'Upload a gallery image', tags: ['Gallery'], security: [['bearerAuth' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\MediaType(mediaType: 'multipart/form-data', schema: new OA\Schema(type: 'object', required: ['image_type_id', 'image'], properties: [new OA\Property(property: 'image_type_id', type: 'integer'), new OA\Property(property: 'image', type: 'string', format: 'binary', description: 'Upload one JPG, PNG, WebP, or AVIF image, up to 10 MB'), new OA\Property(property: 'alt_text', type: 'string', nullable: true), new OA\Property(property: 'caption', type: 'string', nullable: true), new OA\Property(property: 'sort_order', type: 'integer', default: 0), new OA\Property(property: 'is_active', type: 'boolean', default: true)]))), responses: [new OA\Response(response: 201, description: 'Gallery image uploaded'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required'), new OA\Response(response: 422, description: 'Invalid image or image type')])]
    public function storeImage(StoreGalleryImageRequest $request): JsonResponse
    {
        $data = $request->validated();
        $path = $request->file('image')->store('gallery-images', 'public');

        try {
            $image = GalleryImage::query()->create([
                'image_type_id' => $data['image_type_id'],
                'path' => $path,
                'alt_text' => $data['alt_text'] ?? null,
                'caption' => $data['caption'] ?? null,
                'sort_order' => $data['sort_order'] ?? 0,
                'is_active' => $data['is_active'] ?? true,
            ])->load('imageType');
        } catch (\Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return api_success(GalleryImageResource::make($image)->resolve(), 'Gallery image uploaded successfully.', 201);
    }

    #[OA\Patch(path: '/api/v1/gallery/images/{galleryImage}/deactivate', summary: 'Deactivate a gallery image', tags: ['Gallery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'galleryImage', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Gallery image deactivated'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required'), new OA\Response(response: 404, description: 'Image not found')])]
    public function deactivateImage(GalleryImage $galleryImage): JsonResponse
    {
        $galleryImage->update(['is_active' => false]);

        return api_success(GalleryImageResource::make($galleryImage->load('imageType')), 'Gallery image deactivated successfully.');
    }

    #[OA\Delete(path: '/api/v1/gallery/images/{galleryImage}', summary: 'Delete a gallery image', tags: ['Gallery'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'galleryImage', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Gallery image deleted'), new OA\Response(response: 401, description: 'Unauthenticated'), new OA\Response(response: 403, description: 'Administrator access required'), new OA\Response(response: 404, description: 'Image not found')])]
    public function destroyImage(GalleryImage $galleryImage): JsonResponse
    {
        $path = $galleryImage->path;
        $galleryImage->delete();
        Storage::disk('public')->delete($path);

        return api_success(null, 'Gallery image deleted successfully.');
    }
}
