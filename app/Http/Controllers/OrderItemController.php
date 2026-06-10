<?php

namespace App\Http\Controllers;

use App\Models\OrderItem;
use Illuminate\Http\Request;

class OrderItemController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth('api')->user();

        if ($user->role === 'admin') {
            $orderItems = OrderItem::with(['order.user', 'ticketType.concert', 'tickets'])->get();
        } else {
            $orderItems = OrderItem::whereHas('order', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with(['order', 'ticketType.concert', 'tickets'])->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'Order items retrieved successfully',
            'data' => $orderItems
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        return response()->json([
            'success' => false,
            'message' => 'Order items are created automatically when placing an order. Please use POST /api/orders instead.'
        ], 400);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth('api')->user();
        $orderItem = OrderItem::with(['order.user', 'ticketType.concert', 'tickets'])->find($id);

        if (!$orderItem) {
            return response()->json([
                'success' => false,
                'message' => 'Order item not found'
            ], 404);
        }

        if ($user->role !== 'admin' && $orderItem->order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this order item'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order item retrieved successfully',
            'data' => $orderItem
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Updating order items directly is not allowed.'
        ], 400);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Deleting order items directly is not allowed.'
        ], 400);
    }
}
