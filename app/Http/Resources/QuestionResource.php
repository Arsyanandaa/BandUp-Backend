<?php

namespace App\Http\Resources;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'lesson_id' => $this->lesson_id,
            'passage' => $this->passage,
            'audio_url' => $this->audio_url,
            'prompt' => $this->prompt,
            'options' => OptionResource::collection($this->whenLoaded('options')),
        ];
    }
}
