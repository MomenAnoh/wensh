<?php

namespace App\Services\Admin;

use Illuminate\Session\Store;

class AdminLocaleService
{
    public function update(Store $session, string $locale): void
    {
        $session->put('admin_locale', $locale);
    }
}
