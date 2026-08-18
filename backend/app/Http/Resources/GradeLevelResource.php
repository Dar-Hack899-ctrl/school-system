<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GradeLevelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'level_order' => $this->level_order,
            'stage' => $this->stage,
            'stage_label' => match ($this->stage) {
                'primary' => 'ابتدائي',
                'middle' => 'إعدادي',
                'secondary' => 'ثانوي',
                default => $this->stage,
            },
            'sections_count' => $this->whenCounted('sections'),
            'subjects' => SubjectResource::collection($this->whenLoaded('subjects')),
        ];
    }
}
