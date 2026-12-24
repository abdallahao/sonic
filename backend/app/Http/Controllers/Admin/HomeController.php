<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\HomeManagement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(private readonly HomeManagement $management) {}

    public function index(Request $request): View
    {
        return view('admin.home.index', $this->management->index($request));
    }
}
