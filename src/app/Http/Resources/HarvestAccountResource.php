<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HarvestAccountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'uuid'                => $this->uuid,
            'company_uuid'        => $this->company_uuid,
            'harvest_email'       => $this->harvest_email,
            'harvest_user_id'     => $this->harvest_user_id,
            'harvest_account_id'  => $this->harvest_account_id,
            'is_active'           => $this->is_active,
            'token_expires_at'    => $this->token_expires_at?->toIso8601String(),
            'created_at'          => $this->created_at?->toIso8601String(),
            'updated_at'          => $this->updated_at?->toIso8601String(),
        ];
    }
}
