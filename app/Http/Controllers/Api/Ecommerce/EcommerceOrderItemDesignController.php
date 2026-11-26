<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceOrder;
use App\Models\EcommerceOrderItem;
use App\Models\EcommerceOrderItemDesign;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class EcommerceOrderItemDesignController extends Controller
{
    /**
     * Pastikan item memang milik order yang diminta.
     */
    private function verifyItem(
        EcommerceOrder $order,
        EcommerceOrderItem $item
    ): void {
        abort_unless(
            (int) $item->ecommerce_order_id === (int) $order->id,
            404,
            'Item tidak ditemukan pada pesanan ini.'
        );
    }

    /**
     * GET /api/ecommerce/orders/{order}/items/{item}/designs
     *
     * Mengambil daftar slot desain sebanyak qty item.
     */
    public function index(
        EcommerceOrder $order,
        EcommerceOrderItem $item
    ) {
        $this->verifyItem($order, $item);

        $disk = Storage::disk('public');

        $groups = $item->designs()
            ->orderBy('design_number')
            ->get()
            ->map(function ($design) use ($order, $item, $disk) {

                $exists = $disk->exists(
                    $design->design_image_path
                );

                return [
                    'id' => $design->id,
                    'design_number' => $design->design_number,
                    'design_qty' => $design->design_qty,
                    'saved' => $exists,
                    'status' => $exists
                        ? $design->status
                        : null,
                    'pin_size_mm' => $design->pin_size_mm,
                    'design_data' => $design->design_data,
                    'saved_at' => $design->saved_at,

                    'image_endpoint' => $exists
                        ? "/ecommerce/orders/{$order->id}/items/{$item->id}/designs/{$design->id}/image"
                        : null,
                ];
            })
            ->values();

        $assignedQty = (int) $groups->sum('design_qty');

        $savedQty = (int) $groups
            ->where('saved', true)
            ->sum('design_qty');

        return response()->json([
            'success' => true,

            'data' => [
                'order_id' => $order->id,
                'item_id' => $item->id,

                'total_qty' => (int) $item->qty,

                'assigned_qty' => $assignedQty,

                'saved_qty' => $savedQty,

                'remaining_qty' => max(
                    0,
                    (int) $item->qty - $assignedQty
                ),

                'design_status' => $item->design_status,

                'production_status' =>
                    $item->production_status,

                'is_finalized' =>
                    $item->design_status === 'selesai',

                'groups' => $groups,
            ],
        ]);
    }

    /**
     * GET /api/ecommerce/orders/{order}/items/{item}/designs/{design}/image
     *
     * Menampilkan gambar desain.
     */
    public function image(
        EcommerceOrder $order,
        EcommerceOrderItem $item,
        EcommerceOrderItemDesign $design
    ) {
        $this->verifyItem($order, $item);

        abort_unless(
            (int) $design->ecommerce_order_item_id === (int) $item->id,
            404,
            'Desain tidak ditemukan.'
        );

        $disk = Storage::disk('public');

        abort_unless(
            $disk->exists($design->design_image_path),
            404,
            'File desain tidak ditemukan.'
        );

        return $disk->response(
            $design->design_image_path,
            null,
            [
                'Cache-Control' => 'no-store',
            ],
            'inline'
        );
    }

    /**
     * POST /api/ecommerce/orders/{order}/items/{item}/designs
     *
     * Menyimpan atau memperbarui SATU slot desain.
     *
     * Status desain item menjadi proses_desain.
     * Tidak mengubahnya menjadi selesai.
     */
    public function store(
        Request $request,
        EcommerceOrder $order,
        EcommerceOrderItem $item
    ) {
        $this->verifyItem($order, $item);

        if ($item->design_status === 'selesai') {
            return response()->json([
                'success' => false,
                'message' => 'Desain sudah difinalisasi.',
            ], 422);
        }

        if (in_array(
            $item->production_status,
            [
                'proses_produksi',
                'selesai',
            ],
            true
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Produksi sudah berjalan.',
            ], 422);
        }

        $validated = $request->validate([
            'design_number' => [
                'required',
                'integer',
                'min:1',
            ],

            'design_qty' => [
                'required',
                'integer',
                'min:1',
            ],

            'design_image' => [
                'required',
                'image',
                'mimes:png,jpg,jpeg,webp',
                'max:15360',
            ],

            'pin_size_mm' => [
                'required',
                'integer',
                Rule::in([
                    44,
                    58,
                ]),
            ],

            'design_data' => [
                'nullable',
                'json',
            ],
        ]);

        $designNumber =
            (int) $validated['design_number'];

        $designQty =
            (int) $validated['design_qty'];

        $disk = Storage::disk('public');

        $newPath = $request
            ->file('design_image')
            ->store(
                "ecommerce/orders/{$order->id}/items/{$item->id}/designs",
                'public'
            );

        $oldPath = null;

        try {

            $design = DB::transaction(
                function () use (
                    $order,
                    $item,
                    $validated,
                    $designNumber,
                    $designQty,
                    $newPath,
                    &$oldPath
                ) {

                    $lockedItem =
                        EcommerceOrderItem::query()
                            ->whereKey($item->id)
                            ->lockForUpdate()
                            ->firstOrFail();

                    if (
                        $lockedItem->design_status === 'selesai'
                        ||
                        in_array(
                            $lockedItem->production_status,
                            [
                                'proses_produksi',
                                'selesai',
                            ],
                            true
                        )
                    ) {
                        abort(
                            422,
                            'Desain tidak dapat diubah pada status saat ini.'
                        );
                    }

                    $existingDesign =
                        EcommerceOrderItemDesign::query()
                            ->where(
                                'ecommerce_order_item_id',
                                $lockedItem->id
                            )
                            ->where(
                                'design_number',
                                $designNumber
                            )
                            ->first();

                    /**
                     * Hitung alokasi PCS dari kelompok lainnya.
                     */
                    $otherAssignedQty =
                        EcommerceOrderItemDesign::query()
                            ->where(
                                'ecommerce_order_item_id',
                                $lockedItem->id
                            )
                            ->when(
                                $existingDesign,
                                fn ($query) =>
                                    $query->where(
                                        'id',
                                        '!=',
                                        $existingDesign->id
                                    )
                            )
                            ->sum('design_qty');

                    if (
                        $otherAssignedQty + $designQty
                        >
                        (int) $lockedItem->qty
                    ) {
                        abort(
                            422,
                            'Jumlah PCS kelompok desain melebihi jumlah pesanan. Sisa PCS: ' .
                            max(
                                0,
                                (int) $lockedItem->qty
                                -
                                (int) $otherAssignedQty
                            )
                        );
                    }

                    /**
                     * Payload desain.
                     */
                    $payload = [
                        'design_qty' => $designQty,

                        'design_image_path' =>
                            $newPath,

                        'pin_size_mm' =>
                            $validated['pin_size_mm'],

                        'design_data' =>
                            !empty(
                                $validated['design_data']
                            )
                                ? json_decode(
                                    $validated['design_data'],
                                    true
                                )
                                : null,

                        'status' => 'draft',

                        'saved_at' => now(),
                    ];

                    /**
                     * Update desain lama
                     * atau buat desain baru.
                     */
                    if ($existingDesign) {

                        $oldPath =
                            $existingDesign
                                ->design_image_path;

                        $existingDesign
                            ->update($payload);

                        $design =
                            $existingDesign->fresh();

                    } else {

                        $design =
                            EcommerceOrderItemDesign::create([
                                'ecommerce_order_item_id' =>
                                    $lockedItem->id,

                                'design_number' =>
                                    $designNumber,

                                ...$payload,
                            ]);
                    }

                    /**
                     * Status sebelumnya.
                     */
                    $previousDesignStatus =
                        $lockedItem->design_status;

                    /**
                     * Menyimpan draft berarti
                     * desain sedang dikerjakan.
                     */
                    $lockedItem->update([
                        'design_status' =>
                            'proses_desain',
                    ]);

                    /**
                     * HISTORY
                     *
                     * Hanya dibuat jika status
                     * benar-benar berubah.
                     */
                    if (
                        $previousDesignStatus
                        !==
                        'proses_desain'
                    ) {

                        $order->addHistory(
                            newStatus: 'proses_desain',

                            activity:
                                'design_started',

                            previousStatus:
                                $previousDesignStatus,

                            description:
                                'Design process started.',

                            itemId:
                                $lockedItem->id
                        );
                    }

                    return $design;
                }
            );

            /**
             * Hapus file desain lama
             * setelah transaction berhasil.
             */
            if (
                $oldPath
                &&
                $oldPath !== $newPath
                &&
                $disk->exists($oldPath)
            ) {
                $disk->delete($oldPath);
            }

            return response()->json([
                'success' => true,

                'message' =>
                    "Kelompok desain {$designNumber} berhasil disimpan sebagai draft.",

                'data' => [
                    'id' =>
                        $design->id,

                    'design_number' =>
                        $design->design_number,

                    'design_qty' =>
                        $design->design_qty,

                    'status' =>
                        $design->status,

                    'pin_size_mm' =>
                        $design->pin_size_mm,

                    'saved_at' =>
                        $design->saved_at,

                    'design_status' =>
                        'proses_desain',
                ],
            ]);

        } catch (Throwable $exception) {

            /**
             * Jika transaction gagal,
             * hapus file baru.
             */
            if ($disk->exists($newPath)) {
                $disk->delete($newPath);
            }

            throw $exception;
        }
    }

    /**
     * POST /api/ecommerce/orders/{order}/items/{item}/designs/finalize
     *
     * Finalisasi hanya bisa dilakukan
     * jika semua slot tersimpan.
     */
    public function finalize(
        EcommerceOrder $order,
        EcommerceOrderItem $item
    ) {
        $this->verifyItem($order, $item);

        $disk = Storage::disk('public');

        $result = DB::transaction(
            function () use (
                $order,
                $item,
                $disk
            ) {

                $lockedItem =
                    EcommerceOrderItem::query()
                        ->whereKey($item->id)
                        ->lockForUpdate()
                        ->firstOrFail();

                /**
                 * Jika sudah selesai,
                 * jangan buat history baru.
                 */
                if (
                    $lockedItem->design_status
                    ===
                    'selesai'
                ) {
                    return [
                        'success' =>
                            true,

                        'already_finalized' =>
                            true,
                    ];
                }

                /**
                 * Ambil semua kelompok desain.
                 */
                $groups =
                    EcommerceOrderItemDesign::query()
                        ->where(
                            'ecommerce_order_item_id',
                            $lockedItem->id
                        )
                        ->get();

                /**
                 * Total PCS yang dialokasikan.
                 */
                $assignedQty =
                    (int) $groups->sum(
                        'design_qty'
                    );

                /**
                 * Total PCS yang file-nya tersedia.
                 */
                $savedQty =
                    (int) $groups
                        ->filter(
                            fn ($design) =>
                                $disk->exists(
                                    $design
                                        ->design_image_path
                                )
                        )
                        ->sum('design_qty');

                /**
                 * Cari file yang hilang.
                 */
                $missingFiles =
                    $groups
                        ->filter(
                            fn ($design) =>
                                !$disk->exists(
                                    $design
                                        ->design_image_path
                                )
                        )
                        ->pluck(
                            'design_number'
                        )
                        ->values()
                        ->all();

                /**
                 * Validasi finalisasi.
                 */
                if (
                    $assignedQty
                    !==
                    (int) $lockedItem->qty
                    ||
                    $savedQty
                    !==
                    (int) $lockedItem->qty
                    ||
                    !empty($missingFiles)
                ) {
                    return [
                        'success' =>
                            false,

                        'assigned_qty' =>
                            $assignedQty,

                        'saved_qty' =>
                            $savedQty,

                        'total_qty' =>
                            (int) $lockedItem->qty,

                        'missing_files' =>
                            $missingFiles,
                    ];
                }

                /**
                 * Semua desain dianggap selesai.
                 */
                EcommerceOrderItemDesign::query()
                    ->where(
                        'ecommerce_order_item_id',
                        $lockedItem->id
                    )
                    ->update([
                        'status' =>
                            'selesai',

                        'updated_at' =>
                            now(),
                    ]);

                /**
                 * Simpan status desain sebelumnya.
                 */
                $previousDesignStatus =
                    $lockedItem->design_status;

                /**
                 * Finalisasi desain item.
                 */
                $lockedItem->update([
                    'design_status' =>
                        'selesai',

                    'production_status' =>
                        'menunggu_produksi',
                ]);

                /**
                 * HISTORY:
                 *
                 * proses_desain
                 *          ↓
                 * selesai
                 */
                if (
                    $previousDesignStatus
                    !==
                    'selesai'
                ) {

                    $order->addHistory(
                        newStatus: 'selesai',

                        activity:
                            'design_completed',

                        previousStatus:
                            $previousDesignStatus,

                        description:
                            'Design process completed and item is ready for production.',

                        itemId:
                            $lockedItem->id
                    );
                }

                /**
                 * Cek apakah semua item
                 * sudah selesai desain.
                 */
                $allItemsFinished =
                    !$order->items()
                        ->where(
                            'design_status',
                            '!=',
                            'selesai'
                        )
                        ->exists();

                /**
                 * Jika semua item selesai desain,
                 * order masuk antrean produksi.
                 */
                if ($allItemsFinished) {

                    $order->update([
                        'order_status' =>
                            'menunggu_produksi',
                    ]);
                }

                return [
                    'success' =>
                        true,

                    'assigned_qty' =>
                        $assignedQty,

                    'saved_qty' =>
                        $savedQty,

                    'total_qty' =>
                        (int) $lockedItem->qty,
                ];
            }
        );

        /**
         * Jika finalisasi gagal.
         */
        if (!$result['success']) {

            return response()->json([
                'success' =>
                    false,

                'message' =>
                    'Total PCS kelompok desain harus sama dengan jumlah pesanan dan seluruh gambarnya harus tersedia.',

                'data' =>
                    $result,
            ], 422);
        }

        return response()->json([
            'success' =>
                true,

            'message' =>
                'Semua kelompok desain berhasil difinalisasi.',

            'data' =>
                $result,
        ]);
    }

    /**
     * DELETE /api/ecommerce/orders/{order}/items/{item}/designs/{design}
     */
    public function destroy(
        EcommerceOrder $order,
        EcommerceOrderItem $item,
        EcommerceOrderItemDesign $design
    ) {
        $this->verifyItem(
            $order,
            $item
        );

        abort_unless(
            (int) $design->ecommerce_order_item_id
            ===
            (int) $item->id,
            404
        );

        /**
         * Desain tidak boleh dihapus
         * jika sudah final atau produksi berjalan.
         */
        if (
            $item->design_status === 'selesai'
            ||
            in_array(
                $item->production_status,
                [
                    'proses_produksi',
                    'selesai',
                ],
                true
            )
        ) {
            return response()->json([
                'success' =>
                    false,

                'message' =>
                    'Kelompok desain tidak dapat dihapus pada status saat ini.',
            ], 422);
        }

        $path =
            $design->design_image_path;

        $design->delete();

        /**
         * Hapus file gambar.
         */
        if (
            $path
            &&
            Storage::disk('public')
                ->exists($path)
        ) {
            Storage::disk('public')
                ->delete($path);
        }

        /**
         * Cek apakah masih ada
         * kelompok desain.
         */
        $remaining =
            $item->designs()->exists();

        /**
         * Tentukan status desain.
         */
        $previousDesignStatus =
            $item->design_status;

        $newDesignStatus =
            $remaining
                ? 'proses_desain'
                : 'menunggu_desain';

        $item->update([
            'design_status' =>
                $newDesignStatus,
        ]);

        /**
         * Jika penghapusan menyebabkan
         * status berubah, catat history.
         */
        if (
            $previousDesignStatus
            !==
            $newDesignStatus
        ) {

            $order->addHistory(
                newStatus:
                    $newDesignStatus,

                activity:
                    'design_status_changed',

                previousStatus:
                    $previousDesignStatus,

                description:
                    "Design status changed from {$previousDesignStatus} to {$newDesignStatus} after a design group was deleted.",

                itemId:
                    $item->id
            );
        }

        return response()->json([
            'success' =>
                true,

            'message' =>
                'Kelompok desain berhasil dihapus.',
        ]);
    }
}