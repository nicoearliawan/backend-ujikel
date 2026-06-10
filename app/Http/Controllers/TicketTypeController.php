<?php

namespace App\Http\Controllers;

use App\Models\TicketType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TicketTypeController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = TicketType::with('concert');

        // filter berdasarkan ID konser jika disertakan dalam query parameter
        if ($request->has('concert_id')) {
            $query->where('concert_id', $request->concert_id);
        }

        $ticketTypes = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Ticket types retrieved successfully',
            'data' => $ticketTypes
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
            'concert_id' => 'required|exists:concerts,id',
            'name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'quota' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $ticketType = TicketType::create([
            'concert_id' => $request->concert_id,
            'name' => $request->name,
            'price' => $request->price,
            'quota' => $request->quota,
            'sold' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Ticket type created successfully',
            'data' => $ticketType
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $ticketType = TicketType::with('concert')->find($id);

        if (!$ticketType) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket type not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ticket type retrieved successfully',
            'data' => $ticketType
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized action'
            ], 403);
        }

        $ticketType = TicketType::find($id);

        if (!$ticketType) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket type not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            // sometimes : mengabaikan validasi yang fieldnya kosong
            // exists : memilih konser sesuai id
            'concert_id' => 'sometimes|required|exists:concerts,id',
            'name' => 'sometimes|required|string|max:255',
            'price' => 'sometimes|required|numeric|min:0',
            'quota' => 'sometimes|required|integer|min:0',
            'sold' => 'sometimes|required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $ticketType->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Ticket type updated successfully',
            'data' => $ticketType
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

        $ticketType = TicketType::find($id);

        if (!$ticketType) {
            return response()->json([
                'success' => false,
                'message' => 'Ticket type not found'
            ], 404);
        }

        $ticketType->delete();

        return response()->json([
            'success' => true,
            'message' => 'Ticket type deleted successfully'
        ], 200);
    }
}
