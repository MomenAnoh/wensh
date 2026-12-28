<?php

namespace App\Enums;

enum ActivityCategory: string
{
    case Orders = 'orders';
    case Authentication = 'authentication';
    case Payments = 'payments';
    case Wallet = 'wallet';
    case Recharge = 'recharge';
    case Drivers = 'drivers';
    case Users = 'users';
    case CarTypes = 'car_types';
    case ServicePlaces = 'service_places';
    case Complaints = 'complaints';
    case Content = 'content';
    case Countries = 'countries';
    case Settings = 'settings';
    case Admins = 'admins';

    public function label(): string
    {
        return __('admin.activity.categories.'.$this->value);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Orders => 'bi-bag-check',
            self::Authentication => 'bi-shield-lock',
            self::Payments => 'bi-credit-card',
            self::Wallet => 'bi-wallet2',
            self::Recharge => 'bi-cash-coin',
            self::Drivers => 'bi-person-badge',
            self::Users => 'bi-people',
            self::CarTypes => 'bi-car-front',
            self::ServicePlaces => 'bi-geo-alt',
            self::Complaints => 'bi-chat-square-text',
            self::Content => 'bi-file-earmark-text',
            self::Countries => 'bi-globe2',
            self::Settings => 'bi-gear',
            self::Admins => 'bi-person-gear',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Orders, self::CarTypes => 'warning',
            self::Payments, self::Wallet, self::Recharge => 'success',
            self::Drivers, self::Users => 'info',
            self::Complaints => 'danger',
            default => 'primary',
        };
    }
}
