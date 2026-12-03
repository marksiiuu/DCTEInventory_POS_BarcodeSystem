<?php

namespace App\Http\Controllers;

use App\Models\Category;

class CategoryController extends CatalogController
{
    protected function model(): string { return Category::class; }
    protected function label(): string { return 'Category'; }
    protected function plural(): string { return 'Categories'; }
    protected function routeBase(): string { return 'categories'; }
}
