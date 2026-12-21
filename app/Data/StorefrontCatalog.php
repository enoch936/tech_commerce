<?php

namespace App\Data;

use App\Models\Storefront\HomeModel;

class StorefrontCatalog
{
    public static function home(): array
    {
        return (new HomeModel)->home();
    }
}
