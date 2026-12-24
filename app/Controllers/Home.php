<?php

namespace App\Controllers;

use App\Models\CategoryModel;
use App\Models\TagModel;

class Home extends BaseController
{
    public function index(): string
    {
        $categories  = (new CategoryModel())->getAllWithServiceCounts();
        $popularTags = (new TagModel())->getPopularTags(10);

        return view('home/index', [
            'title'           => 'Karigar — Local Services Marketplace',
            'metaDescription' => 'Find verified local service providers and skilled professionals on Karigar. Browse services by category, tag, city, ratings, and availability.',
            'categories'      => $categories,
            'popularTags'     => $popularTags,
        ]);
    }
}
