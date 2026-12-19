<?php

namespace App\Http\Controllers;

use App\Services\ReportService;

class ReportController extends Controller
{
    public function index()
    {
        return view('reports.index', ['types' => ReportService::TYPES]);
    }

    public function download(string $type, ReportService $reports)
    {
        abort_unless(array_key_exists($type, ReportService::TYPES), 404);

        return $reports->download($type);
    }
}
