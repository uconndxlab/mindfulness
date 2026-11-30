<?php

namespace App\Http\Controllers\Admin;

use App\Exports\EventsExport;
use App\Http\Controllers\Controller;

class EventController extends Controller
{
    public function index()
    {
        return view('admin.events');
    }

    public function exportEvents()
    {
        return (new EventsExport)->download('events.csv');
    }
}
