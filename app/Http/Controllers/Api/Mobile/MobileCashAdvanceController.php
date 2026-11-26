<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\CashAdvance;
use Illuminate\Http\Request;

class MobileCashAdvanceController extends Controller
{
    /**
     * Daftar kasbon milik karyawan yang sedang login.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        $employee = $user?->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 403);
        }

        $cashAdvances = CashAdvance::query()
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->paginate(
                $request->integer('per_page', 15)
            );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat kasbon berhasil dimuat.',
            'data' => $cashAdvances,
        ]);
    }

    /**
     * Mengajukan kasbon.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        $employee = $user?->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 403);
        }

        $data = $request->validate([
            'request_date' => [
                'required',
                'date',
            ],
            'amount' => [
                'required',
                'numeric',
                'min:1',
            ],
            'purpose' => [
                'required',
                'string',
                'max:255',
            ],
            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        /*
         * Cegah pengajuan kasbon baru jika masih ada
         * pengajuan yang belum selesai.
         */
        $hasPending = CashAdvance::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [
                'submitted',
                'approved',
            ])
            ->exists();

        if ($hasPending) {
            return response()->json([
                'success' => false,
                'message' => 'Anda masih memiliki pengajuan kasbon yang belum selesai.',
            ], 422);
        }

        $cashAdvance = CashAdvance::create([
            'employee_id' => $employee->id,
            'requested_by' => $user->id,
            'request_number' => $this->generateRequestNumber(),
            'request_date' => $data['request_date'],
            'amount' => $data['amount'],
            'purpose' => trim($data['purpose']),
            'notes' => isset($data['notes'])
                ? trim($data['notes'])
                : null,
            'status' => 'submitted',
        ]);

        $cashAdvance->load([
            'employee:id,employee_number,name',
            'requester:id,name',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan kasbon berhasil dikirim.',
            'data' => $cashAdvance,
        ], 201);
    }

    /**
     * Detail kasbon milik karyawan.
     */
    public function show(Request $request, CashAdvance $cashAdvance)
    {
        $user = $request->user();

        $employee = $user?->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' => 'Data karyawan tidak ditemukan.',
            ], 403);
        }

        if ((int) $cashAdvance->employee_id !== (int) $employee->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses melihat kasbon ini.',
            ], 403);
        }

        $cashAdvance->load([
            'employee:id,employee_number,name',
            'requester:id,name',
            'approver:id,name',
            'disburser:id,name',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Detail kasbon berhasil dimuat.',
            'data' => $cashAdvance,
        ]);
    }

    /**
     * Generate nomor kasbon.
     */
    private function generateRequestNumber(): string
    {
        do {
            $number = 'KSB-' . now()->format('Ymd') . '-' . strtoupper(
                substr(bin2hex(random_bytes(3)), 0, 6)
            );
        } while (
            CashAdvance::where('request_number', $number)->exists()
        );

        return $number;
    }
}