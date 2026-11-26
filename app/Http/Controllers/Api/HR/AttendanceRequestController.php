<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\AttendanceRequest;
use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AttendanceRequestController extends Controller
{
    /**
     * Daftar semua pengajuan absensi.
     * Dipakai oleh HRD/admin.
     */
    public function index(Request $request)
    {
        $query = AttendanceRequest::query()
            ->with([
                'employee:id,employee_number,name,branch_id,area_id',
                'requestedBy:id,name',
                'approvedBy:id,name',
            ])
            ->orderByDesc('attendance_date')
            ->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere(
                        'employee_number',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if ($request->filled('request_type')) {
            $query->where(
                'request_type',
                $request->request_type
            );
        }

        if ($request->filled('approval_status')) {
            $query->where(
                'approval_status',
                $request->approval_status
            );
        }

        if ($request->filled('employee_id')) {
            $query->where(
                'employee_id',
                $request->employee_id
            );
        }

        if ($request->filled('date_from')) {
            $query->whereDate(
                'attendance_date',
                '>=',
                $request->date_from
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'attendance_date',
                '<=',
                $request->date_to
            );
        }

        $perPage = min(
            (int) $request->input('per_page', 20),
            100
        );

        return response()->json(
            $query->paginate($perPage)
        );
    }

    /**
     * Daftar pengajuan milik karyawan yang sedang login.
     *
     * Dipakai oleh aplikasi mobile:
     * GET /api/attendance-requests/my
     */
    public function my(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $employee = Employee::where(
            'user_id',
            $user->id
        )->first();

        if (!$employee) {
            return response()->json([
                'message' =>
                    'Data karyawan untuk akun ini tidak ditemukan.',
            ], 404);
        }

        $requests = AttendanceRequest::query()
            ->with([
                'employee:id,employee_number,name,branch_id,area_id',
                'requestedBy:id,name',
                'approvedBy:id,name',
            ])
            ->where(
                'employee_id',
                $employee->id
            )
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->paginate(20);

        return response()->json($requests);
    }

    /**
     * Detail pengajuan.
     */
    public function show(
        AttendanceRequest $attendanceRequest
    ) {
        $attendanceRequest->load([
            'employee',
            'requestedBy:id,name',
            'approvedBy:id,name',
        ]);

        return response()->json([
            'data' => $attendanceRequest,
        ]);
    }

    /**
     * Membuat pengajuan izin/sakit.
     *
     * Employee otomatis diambil dari user yang login.
     * Mobile TIDAK perlu mengirim employee_id.
     */
    public function store(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'message' => 'Unauthenticated.',
            ], 401);
        }

        /*
         * Cari employee berdasarkan akun user yang sedang login.
         */
        $employee = Employee::where(
            'user_id',
            $user->id
        )->first();

        if (!$employee) {
            return response()->json([
                'message' =>
                    'Data karyawan untuk akun ini tidak ditemukan.',
            ], 404);
        }

        /*
         * Pastikan karyawan aktif.
         */
        if ($employee->employment_status !== 'active') {
            return response()->json([
                'message' =>
                    'Akun karyawan tidak berstatus aktif.',
            ], 422);
        }

        $validated = $request->validate([
            'attendance_date' => [
                'required',
                'date',
            ],

            'request_type' => [
                'required',
                'in:izin,sick,wfh,dinas,cuti',
            ],

            'reason' => [
                'required',
                'string',
                'max:1000',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'attachment' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],

            'doctor_note' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],
        ]);

        /*
         * Cegah pengajuan ganda pada tanggal yang sama
         * jika masih pending atau sudah approved.
         */
        $existing = AttendanceRequest::query()
            ->where(
                'employee_id',
                $employee->id
            )
            ->whereDate(
                'attendance_date',
                $validated['attendance_date']
            )
            ->whereIn(
                'approval_status',
                [
                    'pending',
                    'approved',
                ]
            )
            ->first();

        if ($existing) {
            throw ValidationException::withMessages([
                'attendance_date' => [
                    'Sudah terdapat pengajuan absensi pada tanggal tersebut.',
                ],
            ]);
        }

        $attachmentPath = null;
        $doctorNotePath = null;

        /*
         * Upload lampiran umum.
         */
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request
                ->file('attachment')
                ->store(
                    'attendance-attachments',
                    'public'
                );
        }

        /*
         * Upload surat dokter.
         */
        if ($request->hasFile('doctor_note')) {
            $doctorNotePath = $request
                ->file('doctor_note')
                ->store(
                    'attendance-doctor-notes',
                    'public'
                );
        }

        /*
         * Surat dokter hanya untuk pengajuan sakit.
         */
        if ($validated['request_type'] !== 'sick') {
            $doctorNotePath = null;
        }

        /*
         * Buat pengajuan.
         */
        $attendanceRequest = AttendanceRequest::create([
            'employee_id' => $employee->id,

            'attendance_date' =>
                $validated['attendance_date'],

            'request_type' =>
                $validated['request_type'],

            'reason' =>
                $validated['reason'],

            /*
             * Kalau kolom description tersedia
             * di tabel attendance_requests.
             */
            'description' =>
                $validated['description'] ?? null,

            'attachment_path' =>
                $attachmentPath,

            'doctor_note_path' =>
                $doctorNotePath,

            'approval_status' =>
                'pending',

            'requested_by' =>
                $user->id,
        ]);

        $attendanceRequest->load([
            'employee',
            'requestedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Pengajuan absensi berhasil dibuat.',

            'data' =>
                $attendanceRequest,
        ], 201);
    }

    /**
     * Update pengajuan.
     */
    public function update(
        Request $request,
        AttendanceRequest $attendanceRequest
    ) {
        /*
         * Pengajuan yang sudah disetujui
         * tidak boleh diedit.
         */
        if (
            $attendanceRequest->approval_status ===
            'approved'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan yang sudah disetujui tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'attendance_date' => [
                'required',
                'date',
            ],

            'request_type' => [
                'required',
                'in:izin,sick,wfh,dinas,cuti',
            ],

            'reason' => [
                'required',
                'string',
                'max:1000',
            ],

            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'attachment' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],

            'doctor_note' => [
                'nullable',
                'file',
                'max:5120',
                'mimes:jpg,jpeg,png,pdf',
            ],
        ]);

        $data = [
            'attendance_date' =>
                $validated['attendance_date'],

            'request_type' =>
                $validated['request_type'],

            'reason' =>
                $validated['reason'],

            'description' =>
                $validated['description'] ?? null,
        ];

        /*
         * Upload lampiran baru.
         */
        if ($request->hasFile('attachment')) {

            if (
                $attendanceRequest->attachment_path
            ) {
                Storage::disk('public')->delete(
                    $attendanceRequest->attachment_path
                );
            }

            $data['attachment_path'] =
                $request
                    ->file('attachment')
                    ->store(
                        'attendance-attachments',
                        'public'
                    );
        }

        /*
         * Upload surat dokter baru.
         */
        if ($request->hasFile('doctor_note')) {

            if (
                $attendanceRequest->doctor_note_path
            ) {
                Storage::disk('public')->delete(
                    $attendanceRequest->doctor_note_path
                );
            }

            $data['doctor_note_path'] =
                $request
                    ->file('doctor_note')
                    ->store(
                        'attendance-doctor-notes',
                        'public'
                    );
        }

        /*
         * Jika bukan sakit,
         * hapus surat dokter.
         */
        if (
            $validated['request_type'] !== 'sick'
        ) {

            if (
                $attendanceRequest->doctor_note_path
            ) {
                Storage::disk('public')->delete(
                    $attendanceRequest->doctor_note_path
                );
            }

            $data['doctor_note_path'] = null;
        }

        $attendanceRequest->update($data);

        $attendanceRequest->load([
            'employee',
            'requestedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Pengajuan berhasil diperbarui.',

            'data' =>
                $attendanceRequest,
        ]);
    }

    /**
     * Approve pengajuan.
     *
     * Setelah disetujui:
     *
     * izin  -> attendance_records.status = izin
     * sakit -> attendance_records.status = sick
     *
     * Tidak menggunakan GPS palsu.
     */
    public function approve(
        AttendanceRequest $attendanceRequest
    ) {
        if (
            $attendanceRequest->approval_status ===
            'approved'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan sudah disetujui sebelumnya.',
            ], 422);
        }

        if (
            $attendanceRequest->approval_status ===
            'rejected'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan yang ditolak tidak dapat langsung disetujui.',
            ], 422);
        }

        $attendanceRequest->load('employee');

        $employee =
            $attendanceRequest->employee;

        if (!$employee) {
            throw ValidationException::withMessages([
                'employee_id' => [
                    'Data karyawan tidak ditemukan.',
                ],
            ]);
        }

        /*
         * Tentukan lokasi penempatan.
         *
         * Prioritas:
         * 1. branch
         * 2. area
         */
        $locationType = null;
        $locationId = null;

        if (!empty($employee->branch_id)) {

            $locationType = 'branch';
            $locationId =
                $employee->branch_id;

        } elseif (!empty($employee->area_id)) {

            $locationType = 'area';
            $locationId =
                $employee->area_id;
        }

        /*
         * attendance_records membutuhkan
         * location_type dan location_id.
         */
        if (
            !$locationType ||
            !$locationId
        ) {
            throw ValidationException::withMessages([
                'location' => [
                    'Karyawan belum memiliki penempatan cabang atau area.',
                ],
            ]);
        }

        /*
         * Tentukan status attendance.
         */
        $status =
            $attendanceRequest->request_type === 'sick'
                ? 'sick'
                : (
                    $attendanceRequest->request_type === 'izin'
                        ? 'izin'
                        : $attendanceRequest->request_type
                );

        DB::transaction(
            function () use (
                $attendanceRequest,
                $locationType,
                $locationId,
                $status
            ) {

                /*
                 * Untuk izin/sakit:
                 *
                 * - Tidak ada GPS
                 * - check_in_at NULL
                 * - check_out_at NULL
                 */
                AttendanceRecord::updateOrCreate(
                    [
                        'employee_id' =>
                            $attendanceRequest->employee_id,

                        'attendance_date' =>
                            $attendanceRequest->attendance_date,
                    ],

                    [
                        'location_type' =>
                            $locationType,

                        'location_id' =>
                            $locationId,

                        'status' =>
                            $status,

                        'notes' =>
                            $attendanceRequest->reason,

                        'approved_by' =>
                            auth()->id(),

                        'approved_at' =>
                            now(),
                    ]
                );

                /*
                 * Update status pengajuan.
                 */
                $attendanceRequest->update([
                    'approval_status' =>
                        'approved',

                    'approved_by' =>
                        auth()->id(),

                    'approved_at' =>
                        now(),

                    'rejection_reason' =>
                        null,
                ]);
            }
        );

        $attendanceRequest->load([
            'employee',
            'requestedBy:id,name',
            'approvedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Pengajuan berhasil disetujui dan absensi telah dibuat.',

            'data' =>
                $attendanceRequest,
        ]);
    }

    /**
     * Reject pengajuan.
     */
    public function reject(
        Request $request,
        AttendanceRequest $attendanceRequest
    ) {
        if (
            $attendanceRequest->approval_status ===
            'approved'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan yang sudah disetujui tidak dapat ditolak.',
            ], 422);
        }

        if (
            $attendanceRequest->approval_status ===
            'rejected'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan sudah ditolak sebelumnya.',
            ], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $attendanceRequest->update([
            'approval_status' =>
                'rejected',

            'approved_by' =>
                auth()->id(),

            'approved_at' =>
                now(),

            'rejection_reason' =>
                $validated['rejection_reason'],
        ]);

        $attendanceRequest->load([
            'employee',
            'requestedBy:id,name',
            'approvedBy:id,name',
        ]);

        return response()->json([
            'message' =>
                'Pengajuan berhasil ditolak.',

            'data' =>
                $attendanceRequest,
        ]);
    }

    /**
     * Hapus pengajuan.
     */
    public function destroy(
        AttendanceRequest $attendanceRequest
    ) {
        /*
         * Pengajuan yang sudah approved
         * tidak boleh dihapus karena
         * attendance record sudah dibuat.
         */
        if (
            $attendanceRequest->approval_status ===
            'approved'
        ) {
            return response()->json([
                'message' =>
                    'Pengajuan yang sudah disetujui tidak dapat dihapus.',
            ], 422);
        }

        DB::transaction(
            function () use (
                $attendanceRequest
            ) {

                /*
                 * Hapus lampiran umum.
                 */
                if (
                    $attendanceRequest->attachment_path
                ) {
                    Storage::disk('public')->delete(
                        $attendanceRequest->attachment_path
                    );
                }

                /*
                 * Hapus surat dokter.
                 */
                if (
                    $attendanceRequest->doctor_note_path
                ) {
                    Storage::disk('public')->delete(
                        $attendanceRequest->doctor_note_path
                    );
                }

                $attendanceRequest->delete();
            }
        );

        return response()->json([
            'message' =>
                'Pengajuan berhasil dihapus.',
        ]);
    }
}