<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Models\Order;
use App\Services\Admin\AdminOrderService;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(private readonly AdminOrderService $orderService) {}

    public function index(OrderIndexRequest $request): View
    {
        return view('admin.orders.index', $this->orderService->indexData($request->validated()));
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', $this->orderService->showData($order));
    }
}
