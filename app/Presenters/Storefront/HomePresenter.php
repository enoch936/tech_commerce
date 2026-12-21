<?php

namespace App\Presenters\Storefront;

use App\Models\Storefront\HomeModel;

class HomePresenter
{
    public function __construct(private readonly HomeModel $model)
    {
    }

    public function present(): array
    {
        $data = $this->model->home();

        return [
            'data' => $data,
            'hero' => $data['content']['hero'],
            'fleet' => $data['content']['fleet'],
            'story' => $data['content']['story'],
            'shop' => $data['content']['shop'],
            'services' => $data['content']['services'],
            'cta' => $data['content']['cta'],
            'categories' => $data['categories'],
        ];
    }
}
