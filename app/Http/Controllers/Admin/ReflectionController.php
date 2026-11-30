<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ReflectionsExport;
use App\Http\Controllers\Controller;

class ReflectionController extends Controller
{
    public function index()
    {
        return view('admin.reflections');
    }

    public function exportReflections()
    {
        return (new ReflectionsExport)->download('reflections.csv');
    }
}
