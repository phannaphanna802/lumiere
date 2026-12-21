<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\ViewModels\HomePageViewModel;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(HomePageViewModel $viewModel): View
    {
        return view('storefront.home', $viewModel->toArray());
    }
}
