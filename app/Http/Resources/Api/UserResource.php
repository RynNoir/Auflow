<?php

namespace App\Http\Resources\Api;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'cabang_id' => $this->cabang_id,
            'is_active' => $this->is_active,
            'cabang' => $this->whenLoaded('cabang', fn (): ?array => $this->cabang ? [
                'id' => $this->cabang->id,
                'nama' => $this->cabang->nama,
                'alamat' => $this->cabang->alamat,
                'is_active' => $this->cabang->is_active,
            ] : null),
        ];
    }
}
