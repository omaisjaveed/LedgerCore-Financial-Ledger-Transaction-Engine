<?php

namespace App\Http\Resources\Concerns;

trait WithApiEnvelope
{
    /**
     * @return array<string, mixed>
     */
    public function with($request): array
    {
        return [
            'success' => true,
            'message' => $this->additional['api_message'] ?? $this->additional['message'] ?? 'OK',
        ];
    }

    /**
     * @param  mixed  $resource
     * @return \Illuminate\Http\Resources\Json\AnonymousResourceCollection
     */
    public static function envelopeCollection($resource, string $message = 'OK')
    {
        return static::collection($resource)->additional([
            'success' => true,
            'message' => $message,
        ]);
    }
}
