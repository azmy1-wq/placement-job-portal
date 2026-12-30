<?php

namespace App\Http\Resources;

use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An application as its candidate sees it.
 *
 * @mixin Application
 */
class ApplicationResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'opportunity_id' => $this->opportunity_id,
            'status' => $this->status,
            'applied_at' => $this->applied_at,
            'cover_letter' => $this->cover_letter,
            'has_resume' => $this->resume_path !== null,
        ];
    }
}
