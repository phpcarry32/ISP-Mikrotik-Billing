<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class IconController extends Controller
{
    public function __invoke(): View
    {
        $icons = json_decode(file_get_contents(resource_path('data/bootstrap-icons.json')), true, flags: JSON_THROW_ON_ERROR);

        return view('admin.icons', compact('icons'));
    }
}
