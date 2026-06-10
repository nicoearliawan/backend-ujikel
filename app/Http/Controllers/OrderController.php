<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Exception;
use App\Exports\OrdersExport;
use Maatwebsite\Excel\Facades\Excel;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth('api')->user();

        if ($user->role === 'admin') {
            $orders = Order::with(['user', 'orderItems.ticketType.concert', 'payment'])->get();
        } else {
            $orders = Order::with(['orderItems.ticketType.concert', 'payment'])
                ->where('user_id', $user->id)
                ->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'Orders retrieved successfully',
            'data' => $orders
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'items' => 'required|array|min:1',
            'items.*.ticket_type_id' => 'required|exists:ticket_types,id',
            'items.*.quantity' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth('api')->user();

        try {
            // Menggunakan DB Transaction untuk mencegah inkonsistensi data / race conditions
            return DB::transaction(function () use ($request, $user) {
                $totalPrice = 0;
                $orderItemsData = [];

                // validasi kuota tiket & kumpulkan data subtotal
                foreach ($request->items as $item) {
                    // Lock record ticket_type untuk mencegah pembelian ganda di saat bersamaan
                    $ticketType = TicketType::lockForUpdate()->find($item['ticket_type_id']);
                    $availableQuota = $ticketType->quota - $ticketType->sold;

                    if ($item['quantity'] > $availableQuota) {
                        throw new Exception("Ticket type '{$ticketType->name}' is sold out or has insufficient quota. Available: {$availableQuota}");
                    }

                    $subtotal = $ticketType->price * $item['quantity'];
                    $totalPrice += $subtotal;

                    $orderItemsData[] = [
                        'ticket_type' => $ticketType,
                        'quantity' => $item['quantity'],
                        'subtotal' => $subtotal
                    ];
                }

                // buat data Order utama
                $order = Order::create([
                    'user_id' => $user->id,
                    'order_code' => 'ORDER-' . time() . strtoupper(Str::random(4)),
                    'total_price' => $totalPrice,
                    'status' => 'pending',
                ]);

                // simpan detail item dan naikkan jumlah sold pada TicketType
                foreach ($orderItemsData as $itemData) {
                    $ticketType = $itemData['ticket_type'];

                    $order->orderItems()->create([
                        'ticket_type_id' => $ticketType->id,
                        'quantity' => $itemData['quantity'],
                        'subtotal' => $itemData['subtotal']
                    ]);

                    // Tambahkan jumlah tiket terjual
                    $ticketType->increment('sold', $itemData['quantity']);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'Order created successfully. Please complete the payment.',
                    'data' => $order->load('orderItems.ticketType.concert')
                ], 201);
            });
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Order failed'
            ], 400);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth('api')->user();
        $order = Order::with(['orderItems.ticketType.concert', 'payment'])->find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        }

        // Keamanan: Customer hanya boleh melihat order miliknya sendiri
        if ($user->role !== 'admin' && $order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this order'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order retrieved successfully',
            'data' => $order
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = auth('api')->user();
        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        }

        // Customer hanya boleh membatalkan order miliknya sendiri (ubah status ke 'cancel')
        if ($user->role !== 'admin') {
            if ($order->user_id !== $user->id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized action'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'status' => 'required|in:cancel',
            ]);
        } else {
            // Admin bisa mengubah status ke apa saja (pending, paid, cancel)
            $validator = Validator::make($request->all(), [
                'status' => 'required|in:pending,paid,cancel',
            ]);
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $newStatus = $request->status;

        if ($newStatus === 'cancel' && $order->status !== 'cancel') {
            try {
                DB::transaction(function () use ($order, $newStatus) {
                    foreach ($order->orderItems as $item) {
                        $ticketType = TicketType::find($item->ticket_type_id);
                        if ($ticketType) {
                            $ticketType->decrement('sold', $item->quantity);
                        }
                    }
                    $order->update(['status' => $newStatus]);
                });
            } catch (Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to cancel order',
                ], 500);
            }
        } else {
            $order->update(['status' => $newStatus]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Order updated successfully',
            'data' => $order
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action. Only admins can delete orders.'
            ], 403);
        }

        $order = Order::find($id);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found'
            ], 404);
        }

        // Jika order didelete saat masih 'pending', kembalikan kuota tiket
        if ($order->status === 'pending') {
            foreach ($order->orderItems as $item) {
                $ticketType = TicketType::find($item->ticket_type_id);
                if ($ticketType) {
                    $ticketType->decrement('sold', $item->quantity);
                }
            }
        }

        $order->delete();

        return response()->json([
            'success' => true,
            'message' => 'Order deleted successfully'
        ], 200);
    }

    public function exportExcel()
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action. Only admins can export orders.'
            ], 403);
        }

        return Excel::download(new OrdersExport, 'Laporan_Pemesanan_Tiket.xlsx');
    }
}
