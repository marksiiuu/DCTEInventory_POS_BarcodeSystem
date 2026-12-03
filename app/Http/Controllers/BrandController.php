<?php

namespace App\Http\Controllers;

use App\Models\Brand;

class BrandController extends CatalogController
{
    protected function model(): string { return Brand::class; }
    protected function label(): string { return 'Brand'; }
    protected function plural(): string { return 'Brands'; }
    protected function routeBase(): string { return 'brands'; }
}
