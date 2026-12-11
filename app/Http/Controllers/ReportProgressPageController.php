<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ReportProgressPageController extends Controller
{
    public function index(): View
    {
        return view('reports.assigned.index');
    }

    public function show(int $id): View
    {
        return view('reports.assigned.show', ['reportId' => $id]);
    }
}
