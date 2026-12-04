<?php

namespace App\Modules\Catalog\Http\Resources;

use App\Modules\Catalog\Models\Category;
use App\Services\ProductImageResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'slug' => $this->slug,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'icon' => $this->icon,
            'image_url' => ProductImageResolver::resolveCategoryImage($this->image_key, $this->slug),
            'is_active' => (bool) $this->is_active,
            'is_assignable' => (bool) $this->is_assignable,
            'is_nav_visible' => (bool) $this->is_nav_visible,
            'sort_order' => $this->sort_order,
            'children' => $this->whenLoaded(
                'children',
                fn (): array => CategoryResource::collection($this->children)->resolve($request)
            ),
        ];
    }
}
