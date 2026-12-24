<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Panel\AdminOrders;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(private readonly AdminOrders $management) {}

    public function index(Request $request): View
    {
        return view('admin.orders.index', $this->management->index($request));
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->management->export($request);
    }

    public function show(Request $request, string $order): View
    {
        return view('admin.orders.show', $this->management->show($request, $order));
    }
}
