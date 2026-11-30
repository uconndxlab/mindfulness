<?php

namespace App\Http\Controllers\Admin;

use App\Exports\NotesExport;
use App\Http\Controllers\Controller;

class NoteController extends Controller
{
    public function index()
    {
        return view('admin.notes');
    }

    public function exportNotes()
    {
        return (new NotesExport)->download('journals.csv');
    }
}
