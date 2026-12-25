<?php

namespace App\Repositories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Collection;

class CountryRepository
{
    /**
     * @return Collection<int, Country>
     */
    public function active(): Collection
    {
        return Country::query()
            ->active()
            ->orderBy('name_'.app()->getLocale())
            ->get();
    }
}
