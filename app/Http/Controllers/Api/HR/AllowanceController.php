<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\Allowance;
use Illuminate\Http\Request;

class AllowanceController extends Controller
{
    public function index()
    {
        return response()->json([
            'data' => Allowance::orderBy('id')->get()
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $lastId = Allowance::max('id') ?? 0;
        $code = 'TUNJ-' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        $allowance = Allowance::create([
            'code' => $code,
            'name' => $request->name,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'message' => 'Tunjangan berhasil ditambahkan',
            'data' => $allowance
        ], 201);
    }

    public function show($id)
    {
        $allowance = Allowance::findOrFail($id);

        return response()->json([
            'data' => $allowance
        ]);
    }

    public function update(Request $request, $id)
    {
        $allowance = Allowance::findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $allowance->update([
            'name' => $request->name,
            'is_active' => $request->is_active ?? true,
        ]);

        return response()->json([
            'message' => 'Tunjangan berhasil diperbarui',
            'data' => $allowance
        ]);
    }

    public function destroy($id)
    {
        $allowance = Allowance::findOrFail($id);

        $allowance->delete();

        return response()->json([
            'message' => 'Tunjangan berhasil dihapus'
        ]);
    }
}