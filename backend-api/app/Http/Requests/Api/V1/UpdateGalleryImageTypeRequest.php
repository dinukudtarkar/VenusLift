<?php

namespace App\Http\Requests\Api\V1;

use App\Models\GalleryImageType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGalleryImageTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role?->slug === 'admin';
    }

    public function rules(): array
    {
        $type = $this->route('galleryImageType');
        $typeId = $type instanceof GalleryImageType ? $type->id : $type;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'min:1', 'max:120', 'alpha_dash', Rule::unique('gallery_image_types', 'slug')->ignore($typeId)],
            'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }
}
