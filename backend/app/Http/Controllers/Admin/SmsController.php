<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\SmsManagement;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SmsController extends Controller
{
    public function __construct(private readonly SmsManagement $management) {}

    public function index(Request $request): View
    {
        return view('admin.sms.index', $this->management->index($request));
    }
}
