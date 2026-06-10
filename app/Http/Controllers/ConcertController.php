<?php

namespace App\Http\Controllers;

use App\Models\Concert;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class ConcertController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Mengambil konser bersama relasi ticketTypes
        $concerts = Concert::with('ticketTypes')->get();

        return response()->json([
            'success' => true,
            'message' => 'Concerts retrieved successfully',
            'data' => $concerts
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
            'title' => 'required|string|max:255',
            'artist' => 'required|string|max:255',
            'venue' => 'required|string|max:255',
            'concert_date' => 'required|date',
            'concert_time' => 'required',
            'description' => 'nullable|string',
            'poster' => 'required|' . ($request->hasFile('poster') ? 'image|mimes:jpeg,png,jpg,gif,webp|max:2048' : 'string|max:255'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        if ($request->hasFile('poster')) {
            $file = $request->file('poster');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('posters', $filename, 'public');
            $data['poster'] = $path;
        }

        $concert = Concert::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Concert created successfully',
            'data' => $concert
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $concert = Concert::with('ticketTypes')->find($id);

        if (!$concert) {
            return response()->json([
                'success' => false,
                'message' => 'Concert not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Concert retrieved successfully',
            'data' => $concert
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

        $concert = Concert::find($id);

        if (!$concert) {
            return response()->json([
                'success' => false,
                'message' => 'Concert not found'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'sometimes|required|string|max:255',
            'artist' => 'sometimes|required|string|max:255',
            'venue' => 'sometimes|required|string|max:255',
            'concert_date' => 'sometimes|required|date',
            'concert_time' => 'sometimes|required',
            'description' => 'nullable|string',
            'poster' => 'sometimes|required|' . ($request->hasFile('poster') ? 'image|mimes:jpeg,png,jpg,gif,webp|max:2048' : 'string|max:255'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $data = $request->all();

        if ($request->hasFile('poster')) {
            if ($concert->poster && !filter_var($concert->poster, FILTER_VALIDATE_URL)) {
                Storage::disk('public')->delete($concert->poster);
            }

            $file = $request->file('poster');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('posters', $filename, 'public');
            $data['poster'] = $path;
        }

        $concert->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Concert updated successfully',
            'data' => $concert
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

        $concert = Concert::find($id);

        if (!$concert) {
            return response()->json([
                'success' => false,
                'message' => 'Concert not found'
            ], 404);
        }

        // Hapus poster jika ada di storage
        if ($concert->poster && !filter_var($concert->poster, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($concert->poster);
        }

        $concert->delete();

        return response()->json([
            'success' => true,
            'message' => 'Concert deleted successfully'
        ], 200);
    }
}
