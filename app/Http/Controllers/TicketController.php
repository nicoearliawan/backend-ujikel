<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class TicketController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth('api')->user();

        if ($user->role === 'admin') {
            $tickets = Ticket::with(['orderItem.order.user', 'orderItem.ticketType.concert'])->get();
        } else {
            $tickets = Ticket::whereHas('orderItem.order', function ($query) use ($user) {
                $query->where('user_id', $user->id);
            })->with(['orderItem.ticketType.concert'])->get();
        }

        return response()->json([
            'success' => true,
            'message' => 'Tickets retrieved successfully',
            'data' => $tickets
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'order_item_id' => 'required|exists:order_items,id',
            'ticket_code' => 'required|string|max:255|unique:tickets,ticket_code',
            'is_used' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $ticket = Ticket::create([
            'order_item_id' => $request->order_item_id,
            'ticket_code' => $request->ticket_code,
            'is_used' => $request->is_used ?? false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket created successfully',
            'data' => $ticket
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth('api')->user();
        $ticket = Ticket::with(['orderItem.order.user', 'orderItem.ticketType.concert'])->find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        // Keamanan: Customer hanya boleh melihat tiket miliknya sendiri
        if ($user->role !== 'admin' && $ticket->orderItem->order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this ticket'
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ticket retrieved successfully',
            'data' => $ticket
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = auth('api')->user();
        $ticket = Ticket::find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        // Hanya admin/petugas check-in yang berhak merubah status penggunaan tiket
        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'is_used' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Cegah scan ulang jika tiket sudah pernah digunakan
        if ($request->is_used && $ticket->is_used) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket has already been used'
            ], 400);
        }

        $ticket->update([
            'is_used' => $request->is_used,
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->is_used ? 'Ticket checked in successfully' : 'Ticket status updated successfully',
            'data' => $ticket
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
                'message' => 'Unauthorized action'
            ], 403);
        }

        $ticket = Ticket::find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        $ticket->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ticket deleted successfully'
        ], 200);
    }

    /**
     * Check in a ticket using its ticket_code.
     */
    public function checkInByCode(Request $request)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'ticket_code' => 'required|string|exists:tickets,ticket_code',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $ticket = Ticket::where('ticket_code', $request->ticket_code)->first();

        // Cegah scan ulang jika tiket sudah pernah digunakan
        if ($ticket->is_used) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket has already been used'
            ], 400);
        }

        $ticket->update([
            'is_used' => true,
        ]);

        $ticket->load([
            'orderItem.ticketType.concert',
            'orderItem.order.user'
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket checked in successfully via code',
            'data' => $ticket
        ], 200);
    }

    
    public function downloadPdf($id)
    {
        $user = auth('api')->user();
        $ticket = Ticket::with(['orderItem.order.user', 'orderItem.ticketType.concert'])->find($id);

        if (!$ticket) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket not found'
            ], 404);
        }

        // Customer can only download their own ticket
        if ($user->role !== 'admin' && $ticket->orderItem->order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized access to this ticket'
            ], 403);
        }

        $orderItem = $ticket->orderItem;
        $ticketType = $orderItem->ticketType;
        $concert = $ticketType->concert;
        $customer = $orderItem->order->user;

        // Generate QR Code as base64 PNG/SVG
        try {
            $qrcode = base64_encode(QrCode::format('png')->size(150)->errorCorrection('H')->generate($ticket->ticket_code));
        } catch (\Exception $e) {
            $qrcode = base64_encode(QrCode::format('svg')->size(150)->errorCorrection('H')->generate($ticket->ticket_code));
        }

        $pdf = Pdf::loadView('pdf.ticket', compact('ticket', 'concert', 'ticketType', 'customer', 'qrcode'));

        return $pdf->download('Ticket-' . $ticket->ticket_code . '.pdf');
    }
}
