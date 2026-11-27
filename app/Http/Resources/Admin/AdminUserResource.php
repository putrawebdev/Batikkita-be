<?php

namespace App\Http\Resources\Admin;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $attrs = $this->resource->getAttributes();
        $count = fn (string $key) => $this->when(array_key_exists($key, $attrs), fn () => (int) $attrs[$key]);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'is_active' => (bool) $this->is_active,
            'profile_image' => Media::url($this->profile_image),
            'created_at' => $this->created_at,
            'artworks_count' => $count('artworks_count'),
            'quiz_attempts_count' => $count('quiz_attempts_count'),
            'completed_materials_count' => $count('completed_materials_count'),
        ];
    }
}
