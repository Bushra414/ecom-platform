<?php

namespace App\Modules\Identity\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $prefs = is_array($this->preferences) ? $this->preferences : [];

        return [
            'id' => $this->public_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'locale' => $this->locale,
            'status' => $this->status,
            'email_verified' => ! is_null($this->email_verified_at),
            'phone_verified' => ! is_null($this->phone_verified_at),
            'gender' => $prefs['gender'] ?? null,
            'birthdate' => $prefs['birthdate'] ?? null,
            'nationality' => $prefs['nationality'] ?? null,
            'roles' => $this->getRoleNames()->values()->all(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
