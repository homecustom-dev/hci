<?php

namespace App\Http\Controllers\Api\HR;

use App\Http\Controllers\Controller;
use App\Models\AttendanceFaceProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class AttendanceFaceController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | REGISTER FACE
    |--------------------------------------------------------------------------
    */

    public function enroll(Request $request)
    {
        $validator = Validator::make(
            $request->all(),
            [
                'photo' => [
                    'required',
                    'image',
                    'mimes:jpg,jpeg,png',
                    'max:5120',
                ],

                'consent' => [
                    'required',
                    'accepted',
                ],
            ]
        );

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' =>
                    'Data pendaftaran tidak valid.',
                'errors' =>
                    $validator->errors(),
            ], 422);
        }

        $employee =
            $request->user()->employee;

        if (!$employee) {
            return response()->json([
                'success' => false,
                'message' =>
                    'Akun ini belum terhubung dengan data karyawan.',
            ], 403);
        }

        $photo =
            $request->file('photo');

        try {

            $response = Http::timeout(120)
                ->acceptJson()
                ->attach(
                    'file',
                    file_get_contents(
                        $photo->getRealPath()
                    ),
                    $photo->getClientOriginalName()
                )
                ->post(
                    'http://127.0.0.1:8001/register-face'
                );

            if (!$response->successful()) {

                Log::warning(
                    'Face enrollment rejected.',
                    [
                        'employee_id' =>
                            $employee->id,

                        'response' =>
                            $response->json(),
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' =>
                        'Wajah belum berhasil diproses. Pastikan foto jelas dan hanya menampilkan satu wajah.',
                ], 422);
            }

            $embedding =
                $response->json(
                    'data.embedding'
                );

            if (
                !is_array($embedding)
                ||
                count($embedding) !== 512
                ||
                count(
                    array_filter(
                        $embedding,
                        'is_numeric'
                    )
                ) !== 512
            ) {
                Log::error(
                    'Invalid face embedding response.',
                    [
                        'employee_id' =>
                            $employee->id,
                    ]
                );

                return response()->json([
                    'success' => false,
                    'message' =>
                        'Hasil pemrosesan wajah tidak valid.',
                ], 502);
            }

            $profile =
                AttendanceFaceProfile::updateOrCreate(
                    [
                        'employee_id' =>
                            $employee->id,
                    ],
                    [
                        'face_embedding' =>
                            $embedding,

                        'reference_photo_path' =>
                            null,

                        'enrolled_at' =>
                            now(),

                        'is_active' =>
                            true,

                        'consented_at' =>
                            now(),

                        'consent_version' =>
                            '1.0',

                    ]
                );

            return response()->json([
                'success' => true,
                'message' =>
                    'Pendaftaran wajah berhasil.',
                'data' => [
                    'employee_id' =>
                        $employee->id,

                    'enrolled_at' =>
                        $profile->enrolled_at,

                    'is_active' =>
                        $profile->is_active,

                    'model' =>
                        $response->json(
                            'data.model'
                        ),

                    'dimensions' =>
                        $response->json(
                            'data.dimensions'
                        ),
                ],
            ]);

        } catch (
            \Illuminate\Http\Client\ConnectionException $e
        ) {

            Log::error(
                'Face service connection failed.',
                [
                    'employee_id' =>
                        $employee->id,

                    'error' =>
                        $e->getMessage(),
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Layanan Face Recognition tidak dapat dihubungi.',
            ], 503);

        } catch (\Throwable $e) {

            Log::error(
                'Face enrollment failed.',
                [
                    'employee_id' =>
                        $employee->id,

                    'error' =>
                        $e->getMessage(),
                ]
            );

            return response()->json([
                'success' => false,
                'message' =>
                    'Terjadi kesalahan saat mendaftarkan wajah.',
            ], 500);
        }
    }


    public function status(Request $request)
{
    $employee = $request->user()->employee;

    if (!$employee) {
        return response()->json([
            'success' => false,
            'message' => 'Akun ini belum terhubung dengan data karyawan.',
        ], 403);
    }

    $profile = AttendanceFaceProfile::where(
        'employee_id',
        $employee->id
    )
        ->where('is_active', true)
        ->first();

    return response()->json([
        'success' => true,
        'data' => [
            'registered' => $profile !== null,
            'enrolled_at' => $profile?->enrolled_at,
        ],
    ]);
}

    /*
    |--------------------------------------------------------------------------
    | VERIFY FACE
    |--------------------------------------------------------------------------
    */

public function verify(Request $request)
{
    $validator = Validator::make($request->all(), [
        'photo' => [
            'required',
            'image',
            'mimes:jpg,jpeg,png',
            'max:5120',
        ],
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Foto wajah tidak valid.',
            'errors' => $validator->errors(),
        ], 422);
    }

    $employee = $request->user()->employee;

    if (!$employee) {
        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Akun ini belum terhubung dengan data karyawan.',
        ], 403);
    }

    $profile = AttendanceFaceProfile::where(
        'employee_id',
        $employee->id
    )
        ->where('is_active', true)
        ->first();

    if (!$profile) {
        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Wajah karyawan belum terdaftar.',
        ], 422);
    }

    if (
        empty($profile->face_embedding) ||
        !is_array($profile->face_embedding)
    ) {
        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Data face embedding karyawan tidak tersedia.',
        ], 422);
    }

    $photo = $request->file('photo');

    try {

        /*
        |--------------------------------------------------------------------------
        | KIRIM FOTO + REFERENCE EMBEDDING KE PYTHON
        |--------------------------------------------------------------------------
        */

        $response = Http::timeout(120)
            ->acceptJson()
            ->attach(
                'file',
                file_get_contents($photo->getRealPath()),
                $photo->getClientOriginalName()
            )
            ->post(
                'http://127.0.0.1:8001/verify-face',
                [
                    'reference_embedding' => json_encode(
                        array_map(
                            'floatval',
                            $profile->face_embedding
                        )
                    ),
                ]
            );

        /*
        |--------------------------------------------------------------------------
        | AMBIL RESPONSE PYTHON
        |--------------------------------------------------------------------------
        */

        $pythonData = $response->json();

        Log::info('FACE VERIFICATION PYTHON RESPONSE', [
            'employee_id' => $employee->id,
            'http_status' => $response->status(),
            'response' => $pythonData,
        ]);

        /*
        |--------------------------------------------------------------------------
        | PYTHON ERROR
        |--------------------------------------------------------------------------
        */

        if (!$response->successful()) {

            return response()->json([
                'success' => false,
                'verified' => false,
                'message' => $pythonData['message']
                    ?? 'Layanan Face Recognition gagal memproses foto.',
                'data' => [
                    'distance' => $pythonData['data']['distance']
                        ?? null,
                    'threshold' => $pythonData['data']['threshold']
                        ?? null,
                    'confidence' => $pythonData['data']['confidence']
                        ?? null,
                ],
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL HASIL VERIFICATION
        |--------------------------------------------------------------------------
        */

        $verified = (bool) (
            $pythonData['verified']
            ?? false
        );

        $distance = $pythonData['data']['distance']
            ?? null;

        $threshold = $pythonData['data']['threshold']
            ?? null;

        $confidence = $pythonData['data']['confidence']
            ?? null;

        /*
        |--------------------------------------------------------------------------
        | WAJAH TIDAK COCOK
        |--------------------------------------------------------------------------
        */

        if (!$verified) {

            Log::warning('FACE VERIFICATION REJECTED', [
                'employee_id' => $employee->id,
                'distance' => $distance,
                'threshold' => $threshold,
                'confidence' => $confidence,
            ]);

            return response()->json([
                'success' => true,
                'verified' => false,
                'message' => 'Wajah tidak sesuai dengan akun karyawan ini.',
                'data' => [
                    'distance' => $distance,
                    'threshold' => $threshold,
                    'confidence' => $confidence,
                ],
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | WAJAH COCOK
        |--------------------------------------------------------------------------
        */

        Log::info('FACE VERIFICATION ACCEPTED', [
            'employee_id' => $employee->id,
            'distance' => $distance,
            'threshold' => $threshold,
            'confidence' => $confidence,
        ]);

        return response()->json([
            'success' => true,
            'verified' => true,
            'message' => 'Wajah berhasil diverifikasi.',
            'data' => [
                'distance' => $distance,
                'threshold' => $threshold,
                'confidence' => $confidence,
            ],
        ]);

    } catch (\Illuminate\Http\Client\ConnectionException $e) {

        Log::error('FACE SERVICE CONNECTION ERROR', [
            'employee_id' => $employee->id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Layanan Face Recognition tidak dapat dihubungi.',
        ], 503);

    } catch (\Throwable $e) {

        Log::error('FACE VERIFICATION ERROR', [
            'employee_id' => $employee->id,
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'verified' => false,
            'message' => 'Terjadi kesalahan saat memverifikasi wajah.',
            'error' => $e->getMessage(),
        ], 500);
    }
}
}