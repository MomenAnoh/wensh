<?php

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class SettingResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'app_name' => $this->{'app_name_'.app()->getLocale()} ?? $this->app_name_en,
            'logo' => $this->imageUrl($this->logo),
            'splash_screen' => $this->imageUrl($this->splash_screen),
            'primary_color' => $this->primary_color,
            'pricing' => [
                'app_fee' => (float) $this->app_fee,
                'km_price' => (float) $this->km_price,
                'cancel_fee' => (float) $this->cancel_fee,
                'min_allowed_time_for_cancel' => $this->min_allowed_time_for_cancel,
            ],
            'contact' => [
                'phone' => $this->support_phone,
                'email' => $this->support_email,
                'whatsapp' => $this->whatsapp_number,
            ],
            'app_versions' => [
                'android' => [
                    'store_url' => $this->android_store_url,
                    'min_version' => $this->min_android_version,
                ],
                'ios' => [
                    'store_url' => $this->ios_store_url,
                    'min_version' => $this->min_ios_version,
                ],
                'force_update' => $this->force_update,
            ],
            'maintenance_mode' => $this->maintenance_mode,
        ];
    }

    private function imageUrl(?string $path): ?string
    {
        return $path === null ? null : Storage::disk('public')->url($path);
    }
}
