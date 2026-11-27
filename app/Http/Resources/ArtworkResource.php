<?php

namespace App\Http\Resources;

use App\Support\Media;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArtworkResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user('sanctum');
        $isOwner = $viewer && $viewer->id === $this->user_id;
        $isDetail = $request->route('id') !== null;

        return [
            'id' => $this->id,
            'title' => $this->title,
            'image' => Media::url($this->image_path),
            'template' => $this->whenLoaded('template', fn () => $this->template ? [
                'id' => $this->template->id,
                'name' => $this->template->name,
            ] : null),
            // Hanya nama & foto kreator; email tidak pernah ikut
            'creator' => $this->whenLoaded('user', fn () => $this->user ? [
                'name' => $this->user->name,
                'profile_image' => Media::url($this->user->profile_image),
            ] : null),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,

            // Khusus pemilik
            $this->mergeWhen($isOwner, fn () => [
                'template_id' => $this->template_id,
                'is_public' => $this->is_public,
                'is_hidden' => $this->is_hidden,
            ]),
            $this->mergeWhen($isOwner && $isDetail, fn () => [
                'coloring_data' => $this->coloring_data ?: new \stdClass(),
            ]),
        ];
    }
}
