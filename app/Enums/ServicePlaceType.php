<?php

namespace App\Enums;

enum ServicePlaceType: string
{
    case GasStation = 'gas_station';
    case Mechanic = 'mechanic';
    case TireShop = 'tire_shop';

    public function label(): string
    {
        return __('admin.service_places.types.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::GasStation => 'bi-fuel-pump',
            self::Mechanic => 'bi-wrench-adjustable',
            self::TireShop => 'bi-life-preserver',
        };
    }
}
