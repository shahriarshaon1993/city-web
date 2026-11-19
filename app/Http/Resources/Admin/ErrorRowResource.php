<?php

namespace App\Http\Resources\Admin;

use App\Models\ErrorEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * One row of the Errors view (ADM-SCR-19); the trace and user agent are for the detail drawer.
 *
 * @mixin ErrorEvent
 */
class ErrorRowResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'channel' => $this->channel,
            'source' => $this->source,
            'message' => $this->message,
            'exception' => $this->exception,
            'location' => $this->location,
            'url' => $this->url,
            'user_agent' => $this->user_agent,
            'trace' => $this->trace,
            'occurrences' => $this->occurrences,
            'first_seen_at' => $this->first_seen_at->toIso8601String(),
            'last_seen_at' => $this->last_seen_at->toIso8601String(),
        ];
    }
}
