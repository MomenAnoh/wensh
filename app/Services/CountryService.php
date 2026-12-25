<?php

namespace App\Services;

use App\Models\Country;
use App\Repositories\CountryRepository;
use Illuminate\Database\Eloquent\Collection;

class CountryService
{
    public function __construct(private readonly CountryRepository $countryRepository) {}

    /**
     * @return Collection<int, Country>
     */
    public function active(): Collection
    {
        return $this->countryRepository->active();
    }
}
