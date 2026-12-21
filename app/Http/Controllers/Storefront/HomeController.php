<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Presenters\Storefront\HomePresenter;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly HomePresenter $presenter)
    {
    }

    public function index(): View
    {
        return view('home.index', $this->presenter->present());
    }
}
