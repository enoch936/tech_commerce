<?php

namespace App\Data;

class StorefrontCatalog
{
    public static function home(): array
    {
        return (new \App\Models\Storefront\HomeModel())->home();
    }
}