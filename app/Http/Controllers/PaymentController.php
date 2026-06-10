<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\Order;
use App\Models\Ticket;
use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth('api')->user();

        if ($user->role === 'admin') {
            $payments = Payment::with('order.user')->get();
        } else {
            $payments = Payment::whereHas('order', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with('order')->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved successfully',
            'data' => $payments
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'method' => 'required|string|max:255',
            'status' => 'required|in:success,failed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = auth('api')->user();
        $order = Order::find($request->order_id);

        // Otorisasi: Hanya pemilik order atau admin yang bisa membayar
        if ($user->role !== 'admin' && $order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized to pay for this order'
            ], 403);
        }

        // Hanya order berstatus 'pending' yang dapat dibayar
        if ($order->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Order status is ' . $order->status . '. Payment can only be processed for pending orders.'
            ], 400);
        }

        try {
            $payment = DB::transaction(function () use ($request, $order) {
                // buat data transaksi Payment
                $payment = Payment::create([
                    'order_id' => $order->id,
                    'method' => $request->method,
                    'status' => $request->status,
                    'amount' => $order->total_price,
                ]);

                if ($request->status === 'success') {
                    // ubah status order menjadi 'paid'
                    $order->update(['status' => 'paid']);

                    // generate tiket fisik (unique code) untuk setiap kuantitas tiket yang dibeli
                    foreach ($order->orderItems as $item) {
                        for ($i = 0; $i < $item->quantity; $i++) {
                            // Mencari kode unik yang belum pernah dipakai di tabel tickets
                            do {
                                $code = 'TCK-' . strtoupper(Str::random(10));
                            } while (Ticket::where('ticket_code', $code)->exists());

                            Ticket::create([
                                'order_item_id' => $item->id,
                                'ticket_code' => $code,
                                'is_used' => false
                            ]);
                        }
                    }
                } else {
                    // jika status failed, cancel order dan kembalikan kuota tiket (kurangi sold)
                    $order->update(['status' => 'cancel']);

                    foreach ($order->orderItems as $item) {
                        $ticketType = TicketType::find($item->ticket_type_id);
                        if ($ticketType) {
                            $ticketType->decrement('sold', $item->quantity);
                        }
                    }
                }

                return $payment;
            });

            return response()->json([
                'success' => true,
                'message' => $payment->status === 'success' ? 'Payment successful. Tickets generated.' : 'Payment failed. Order has been canceled.',
                'data' => $payment->load('order')
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment processing failed: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth('api')->user();
        $payment = Payment::with('order')->find($id);

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found'
            ], 404);
        }

        // Otorisasi keamanan
        if ($user->role !== 'admin' && $payment->order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this payment record'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment retrieved successfully',
            'data' => $payment
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        return response()->json([
            'success' => false,
            'message' => 'Updating payment records is not allowed to preserve financial transaction history.'
        ], 400);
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
                'message' => 'Unauthorized action. Only admins can delete payment records.'
            ], 403);
        }

        $payment = Payment::find($id);

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment record not found'
            ], 404);
        }

        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment record deleted successfully'
        ], 200);
    }
}
