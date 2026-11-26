<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkScheduleController extends Controller
{
    public function index(Request $request)
    {
        $query = WorkSchedule::with([
            'employee.position',
            'employee.area',
            'employee.branch',
            'shift',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('employee', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('employee_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('shift_id')) {
            $query->where('shift_id', $request->shift_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('area_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('area_id', $request->area_id);
            });
        }

        if ($request->filled('branch_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('branch_id', $request->branch_id);
            });
        }

        if ($request->filled('date')) {
            $query->whereDate(
                'schedule_date',
                $request->date
            );
        }

        if (
            $request->filled('start_date') &&
            $request->filled('end_date')
        ) {
            $query->whereBetween('schedule_date', [
                $request->start_date,
                $request->end_date,
            ]);
        }

        $perPage = min(
            max((int) $request->get('per_page', 10), 1),
            100
        );

        return response()->json(
            $query
                ->orderBy('schedule_date')
                ->orderBy('employee_id')
                ->paginate($perPage)
        );
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],

            'shift_id' => [
                'nullable',
                'exists:shifts,id',
            ],

            'schedule_date' => [
                'required',
                'date',
                'unique:work_schedules,schedule_date,NULL,id,employee_id,' .
                    $request->employee_id,
            ],

            'status' => [
                'required',
                Rule::in([
                    'scheduled',
                    'off',
                    'leave',
                    'permission',
                    'sick',
                    'holiday',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        if (
            $validated['status'] === 'scheduled' &&
            empty($validated['shift_id'])
        ) {
            return response()->json([
                'message' => 'Shift wajib dipilih untuk jadwal kerja.',
                'errors' => [
                    'shift_id' => [
                        'Shift wajib dipilih untuk status terjadwal.',
                    ],
                ],
            ], 422);
        }

        if (
            $validated['status'] !== 'scheduled'
        ) {
            $validated['shift_id'] = null;
        }

        $validated['created_by'] =
            $request->user()?->id;

        $schedule = WorkSchedule::create($validated);

        return response()->json([
            'message' => 'Jadwal kerja berhasil ditambahkan.',
            'data' => $schedule->load([
                'employee.position',
                'employee.area',
                'employee.branch',
                'shift',
            ]),
        ], 201);
    }

    public function show($id)
    {
        $schedule = WorkSchedule::with([
            'employee.position',
            'employee.area',
            'employee.branch',
            'shift',
        ])->findOrFail($id);

        return response()->json([
            'data' => $schedule,
        ]);
    }

    public function update(Request $request, $id)
    {
        $schedule = WorkSchedule::findOrFail($id);

        $validated = $request->validate([
            'employee_id' => [
                'required',
                'exists:employees,id',
            ],

            'shift_id' => [
                'nullable',
                'exists:shifts,id',
            ],

            'schedule_date' => [
                'required',
                'date',
                Rule::unique('work_schedules', 'schedule_date')
                    ->where(
                        fn ($query) =>
                            $query->where(
                                'employee_id',
                                $request->employee_id
                            )
                    )
                    ->ignore($schedule->id),
            ],

            'status' => [
                'required',
                Rule::in([
                    'scheduled',
                    'off',
                    'leave',
                    'permission',
                    'sick',
                    'holiday',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        if (
            $validated['status'] === 'scheduled' &&
            empty($validated['shift_id'])
        ) {
            return response()->json([
                'message' => 'Shift wajib dipilih untuk jadwal kerja.',
                'errors' => [
                    'shift_id' => [
                        'Shift wajib dipilih untuk status terjadwal.',
                    ],
                ],
            ], 422);
        }

        if ($validated['status'] !== 'scheduled') {
            $validated['shift_id'] = null;
        }

        $schedule->update($validated);

        return response()->json([
            'message' => 'Jadwal kerja berhasil diperbarui.',
            'data' => $schedule->fresh()->load([
                'employee.position',
                'employee.area',
                'employee.branch',
                'shift',
            ]),
        ]);
    }

    public function destroy($id)
    {
        $schedule = WorkSchedule::findOrFail($id);

        $schedule->delete();

        return response()->json([
            'message' => 'Jadwal kerja berhasil dihapus.',
        ]);
    }

    public function bulkStore(Request $request)
    {
        $validated = $request->validate([
            'employee_ids' => [
                'required',
                'array',
                'min:1',
            ],

            'employee_ids.*' => [
                'required',
                'exists:employees,id',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'shift_id' => [
                'nullable',
                'exists:shifts,id',
            ],

            'status' => [
                'required',
                Rule::in([
                    'scheduled',
                    'off',
                    'leave',
                    'permission',
                    'sick',
                    'holiday',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
            ],
        ]);

        if (
            $validated['status'] === 'scheduled' &&
            empty($validated['shift_id'])
        ) {
            return response()->json([
                'message' => 'Shift wajib dipilih untuk jadwal terjadwal.',
            ], 422);
        }

        $start = \Carbon\Carbon::parse(
            $validated['start_date']
        );

        $end = \Carbon\Carbon::parse(
            $validated['end_date']
        );

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $validated,
            $start,
            $end,
            &$created,
            &$skipped,
            $request
        ) {
            foreach ($validated['employee_ids'] as $employeeId) {
                $date = $start->copy();

                while ($date->lte($end)) {
                    $exists = WorkSchedule::where(
                        'employee_id',
                        $employeeId
                    )
                        ->whereDate(
                            'schedule_date',
                            $date->format('Y-m-d')
                        )
                        ->exists();

                    if ($exists) {
                        $skipped++;
                    } else {
                        WorkSchedule::create([
                            'employee_id' => $employeeId,
                            'shift_id' =>
                                $validated['status'] === 'scheduled'
                                    ? $validated['shift_id']
                                    : null,
                            'schedule_date' =>
                                $date->format('Y-m-d'),
                            'status' => $validated['status'],
                            'notes' => $validated['notes'] ?? null,
                            'created_by' =>
                                $request->user()?->id,
                        ]);

                        $created++;
                    }

                    $date->addDay();
                }
            }
        });

        return response()->json([
            'message' => 'Jadwal massal berhasil diproses.',
            'created' => $created,
            'skipped' => $skipped,
        ], 201);
    }

    public function bulkWeekly(Request $request)
{
    $validated = $request->validate([
        'employee_ids' => [
            'required',
            'array',
            'min:1',
        ],

        'employee_ids.*' => [
            'required',
            'exists:employees,id',
        ],

        'start_date' => [
            'required',
            'date',
        ],

        'end_date' => [
            'required',
            'date',
            'after_or_equal:start_date',
        ],

        'weekly_schedule' => [
            'required',
            'array',
        ],

        'weekly_schedule.monday' => ['nullable', 'array'],
        'weekly_schedule.tuesday' => ['nullable', 'array'],
        'weekly_schedule.wednesday' => ['nullable', 'array'],
        'weekly_schedule.thursday' => ['nullable', 'array'],
        'weekly_schedule.friday' => ['nullable', 'array'],
        'weekly_schedule.saturday' => ['nullable', 'array'],
        'weekly_schedule.sunday' => ['nullable', 'array'],

        'weekly_schedule.*.shift_id' => [
            'nullable',
            'exists:shifts,id',
        ],

        'weekly_schedule.*.status' => [
            'required',
            Rule::in([
                'scheduled',
                'off',
                'leave',
                'permission',
                'sick',
                'holiday',
            ]),
        ],

        'weekly_schedule.*.notes' => [
            'nullable',
            'string',
        ],
    ]);

    $dayMap = [
        1 => 'monday',
        2 => 'tuesday',
        3 => 'wednesday',
        4 => 'thursday',
        5 => 'friday',
        6 => 'saturday',
        7 => 'sunday',
    ];

    $start = \Carbon\Carbon::parse(
        $validated['start_date']
    );

    $end = \Carbon\Carbon::parse(
        $validated['end_date']
    );

    $created = 0;
    $skipped = 0;

    DB::transaction(function () use (
        $validated,
        $start,
        $end,
        $dayMap,
        &$created,
        &$skipped,
        $request
    ) {
        foreach ($validated['employee_ids'] as $employeeId) {

            $date = $start->copy();

            while ($date->lte($end)) {

                $dayName = $dayMap[$date->dayOfWeekIso];

                $dayConfig =
                    $validated['weekly_schedule'][$dayName]
                    ?? null;

                if ($dayConfig) {

                    $status =
                        $dayConfig['status'] ?? 'off';

                    $shiftId =
                        $status === 'scheduled'
                            ? ($dayConfig['shift_id'] ?? null)
                            : null;

                    /*
                     * Jika scheduled tetapi shift kosong,
                     * jangan membuat jadwal.
                     */
                    if (
                        $status === 'scheduled' &&
                        !$shiftId
                    ) {
                        $date->addDay();
                        continue;
                    }

                    $exists = WorkSchedule::where(
                        'employee_id',
                        $employeeId
                    )
                        ->whereDate(
                            'schedule_date',
                            $date->format('Y-m-d')
                        )
                        ->exists();

                    if ($exists) {
                        $skipped++;
                    } else {
                        WorkSchedule::create([
                            'employee_id' => $employeeId,
                            'shift_id' => $shiftId,
                            'schedule_date' =>
                                $date->format('Y-m-d'),
                            'status' => $status,
                            'notes' =>
                                $dayConfig['notes'] ?? null,
                            'created_by' =>
                                $request->user()?->id,
                        ]);

                        $created++;
                    }
                }

                $date->addDay();
            }
        }
    });

    return response()->json([
        'message' =>
            'Jadwal mingguan berhasil dibuat.',
        'created' => $created,
        'skipped' => $skipped,
    ], 201);
}

}