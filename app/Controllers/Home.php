<?php

namespace App\Controllers;

use App\Models\CategoryModel;

class Home extends BaseController
{
    public function index(): string
    {
        $categories = (new CategoryModel())->getAllWithServiceCounts();

        return view('home/index', [
            'title'      => 'Karigar — Local Services Marketplace',
            'categories' => $categories,
        ]);
    }
}
