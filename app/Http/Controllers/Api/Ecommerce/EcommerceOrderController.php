<?php

namespace App\Http\Controllers\Api\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\EcommerceOrder;
use App\Models\EcommerceOrderActivityType;
use App\Models\EcommerceOrderItem;
use App\Models\EcommerceProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class EcommerceOrderController extends Controller
{
    /**
     * GET /api/ecommerce/orders
     *
     * LIST ORDER
     */

/**
 * GET /api/ecommerce/orders
 *
 * LIST ORDER
 */
public function index(Request $request)
{
    $validated = $request->validate([
        'marketplace' => ['nullable', 'string'],
        'status' => ['nullable', 'string'],
        'production_status' => ['nullable', 'string'],
        'search' => ['nullable', 'string', 'max:150'],
        'page' => ['nullable', 'integer', 'min:1'],
        'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
    ]);

    /*
    |--------------------------------------------------------------------------
    | QUERY DASAR
    |--------------------------------------------------------------------------
    */

    $query = EcommerceOrder::with([
        'items.product.category',
        'items.category',
    ]);

    /*
    |--------------------------------------------------------------------------
    | FILTER MARKETPLACE
    |--------------------------------------------------------------------------
    */

    if (!empty($validated['marketplace'])) {
        $query->where(
            'marketplace',
            $validated['marketplace']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS ORDER
    |--------------------------------------------------------------------------
    */

    if (!empty($validated['status'])) {
        $query->where(
            'order_status',
            $validated['status']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER STATUS PRODUKSI
    |--------------------------------------------------------------------------
    */

    if (!empty($validated['production_status'])) {
        $query->where(
            'production_status',
            $validated['production_status']
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SEARCH
    |--------------------------------------------------------------------------
    */

    if (!empty($validated['search'])) {
        $search = trim($validated['search']);
        $keyword = "%{$search}%";

        $query->where(function ($q) use ($keyword) {
            $q->where('order_number', 'ilike', $keyword)
                ->orWhere('customer_name', 'ilike', $keyword)
                ->orWhere('product_name', 'ilike', $keyword)
                ->orWhere('store_name', 'ilike', $keyword)
                ->orWhere('marketplace', 'ilike', $keyword);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | URUTAN TANGGAL ORDER MARKETPLACE
    |--------------------------------------------------------------------------
    |
    | FIFO:
    | 1. Tanggal order paling lama.
    | 2. Tanggal order terbaru.
    | 3. Jika tanggal sama, gunakan created_at.
    | 4. Tanggal order NULL diletakkan paling bawah.
    |
    */

    $perPage = $validated['per_page'] ?? 10;

    $orders = $query
        ->orderByRaw('ordered_at ASC NULLS LAST')
        ->orderBy('created_at', 'ASC')
        ->orderBy('id', 'ASC')
        ->paginate($perPage)
        ->withQueryString();

    /*
    |--------------------------------------------------------------------------
    | RESPONSE
    |--------------------------------------------------------------------------
    */

    return response()->json([
        'success' => true,
        'message' => 'Data order berhasil diambil.',
        'data' => $orders,
    ]);
}


    /**
     * GET /api/ecommerce/orders/{id}
     *
     * DETAIL ORDER
     */
    public function show(EcommerceOrder $order)
    {
        $order->load([
            'items.product.category',
            'items.category',
            'items.designs',
        ]);

        /*
        |--------------------------------------------------------------------------
        | FALLBACK CATEGORY
        |--------------------------------------------------------------------------
        |
        | Kalau product_category_id pada order item kosong,
        | ambil kategori dari Master Produk.
        |
        */

        $order->items->each(function ($item) {

            if (
                !$item->category &&
                $item->product &&
                $item->product->category
            ) {
                $item->setRelation(
                    'category',
                    $item->product->category
                );
            }

        });

        return response()->json([
            'success' => true,
            'data' => $order,
        ]);
    }

    /**
     * GET /api/ecommerce/orders/{order}/history
     *
     * ORDER HISTORY
     */
public function history(EcommerceOrder $order)
{
    $histories = $order->histories()
        ->with([
            'user:id,name',
            'item:id,ecommerce_order_id,product_name',
            'activityType:id,code,activity,name,description',
        ])
        ->latest()
        ->get();

    return response()->json([
        'success' => true,
        'data' => $histories,
    ]);
}

    /**
     * POST /api/ecommerce/orders/import
     *
     * IMPORT ORDER
     */
    public function import(Request $request)
    {
        $validated = $request->validate([
            'marketplace' => [
                'required',
                'string',
                'in:shopee,tiktok_shop,tokopedia,lazada',
            ],

            'orders' => [
                'required',
                'array',
                'min:1',
            ],

            'orders.*.order_number' => [
                'required',
                'string',
                'max:100',
            ],

            'orders.*.store_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'orders.*.customer_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'orders.*.customer_phone' => [
                'nullable',
                'string',
                'max:50',
            ],

            'orders.*.customer_address' => [
                'nullable',
                'string',
            ],

            'orders.*.product_name' => [
                'required',
                'string',
                'max:255',
            ],

            'orders.*.product_sku' => [
                'nullable',
                'string',
                'max:100',
            ],

            'orders.*.qty' => [
                'required',
                'integer',
                'min:1',
            ],

            'orders.*.price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'orders.*.total_price' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'orders.*.courier' => [
                'nullable',
                'string',
                'max:100',
            ],

            'orders.*.resi' => [
                'nullable',
                'string',
                'max:100',
            ],

            'orders.*.notes' => [
                'nullable',
                'string',
            ],

            'orders.*.ordered_at' => [
                'nullable',
                'date',
            ],
        ]);

        $imported = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use (
            $validated,
            &$imported,
            &$skipped,
            &$errors
        ) {





            
            /*
            |--------------------------------------------------------------------------
            | GROUP BERDASARKAN NOMOR ORDER
            |--------------------------------------------------------------------------
            */
            $importActivityType = EcommerceOrderActivityType::query()
    ->where('code', 20)
    ->where('is_active', true)
    ->firstOrFail();

            $groupedOrders = collect($validated['orders'])
                ->groupBy(function ($row) {
                    return trim(
                        (string) ($row['order_number'] ?? '')
                    );

                    
                });

            /*
            |--------------------------------------------------------------------------
            | LOOP ORDER
            |--------------------------------------------------------------------------
            */

            foreach ($groupedOrders as $orderNumber => $items) {

                /*
                |--------------------------------------------------------------------------
                | CEK NOMOR ORDER
                |--------------------------------------------------------------------------
                */

                if ($orderNumber === '') {

                    $skipped++;

                    $errors[] = [
                        'order_number' => null,
                        'message' => 'Nomor pesanan kosong.',
                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | CEK ORDER SUDAH ADA
                |--------------------------------------------------------------------------
                */

                $existingOrder = EcommerceOrder::where(
                    'order_number',
                    $orderNumber
                )->first();

                if ($existingOrder) {

                    $skipped++;

                    $errors[] = [
                        'order_number' => $orderNumber,
                        'message' => 'Order sudah pernah diimport.',
                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | HEADER ITEM PERTAMA
                |--------------------------------------------------------------------------
                */

                $firstItem = $items->first();

                /*
                |--------------------------------------------------------------------------
                | TOTAL ORDER
                |--------------------------------------------------------------------------
                */

                $totalOrderPrice = $items->sum(function ($item) {
                    return (float) ($item['total_price'] ?? 0);
                });

                /*
                |--------------------------------------------------------------------------
                | CREATE ORDER
                |--------------------------------------------------------------------------
                */

                $order = EcommerceOrder::create([
                    'order_number' => $orderNumber,

                    'marketplace' =>
                        $validated['marketplace'],

                    'store_name' =>
                        $firstItem['store_name'] ?? null,

                    'customer_name' =>
                        $firstItem['customer_name'] ?? null,

                    'customer_phone' =>
                        $firstItem['customer_phone'] ?? null,

                    'customer_address' =>
                        $firstItem['customer_address'] ?? null,

                    'courier' =>
                        $firstItem['courier'] ?? null,

                    'resi' =>
                        $firstItem['resi'] ?? null,

                    'product_name' => null,

                    'product_sku' => null,

                    'qty' => 0,

                    'price' => 0,

                    'total_price' =>
                        $totalOrderPrice,

                    'order_status' =>
                        'menunggu_desain',

                    'production_status' =>
                        'belum_dikirim',

                    'notes' =>
                        $firstItem['notes'] ?? null,

                    'ordered_at' =>
                        $firstItem['ordered_at'] ?? null,

                    'imported_at' => now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | SIMPAN ITEM
                |--------------------------------------------------------------------------
                */

foreach ($items as $item) {

    /*
    |--------------------------------------------------------------------------
    | PRODUCT ID & CATEGORY ID DARI DATA IMPORT
    |--------------------------------------------------------------------------
    */

    $productId =
        $item['product_id'] ?? null;

    $productCategoryId =
        $item['product_category_id'] ?? null;

    /*
    |--------------------------------------------------------------------------
    | CARI MASTER PRODUK
    |--------------------------------------------------------------------------
    */

    $product = null;

    if ($productId) {

        $product =
            EcommerceProduct::with('category')
                ->find($productId);
    }

    if (
        !$product &&
        !empty($item['product_sku'])
    ) {

        $sku = trim(
            (string) $item['product_sku']
        );

        $product =
            EcommerceProduct::with('category')
                ->whereRaw(
                    'LOWER(sku) = ?',
                    [
                        strtolower($sku),
                    ]
                )
                ->first();
    }

    if (
        !$product &&
        !empty($item['product_name'])
    ) {

        $productName = trim(
            (string) $item['product_name']
        );

        $product =
            EcommerceProduct::with('category')
                ->whereRaw(
                    'LOWER(name) = ?',
                    [
                        strtolower($productName),
                    ]
                )
                ->first();
    }

    if ($product) {

        $productId =
            $product->id;

        if (!$productCategoryId) {

            $productCategoryId =
                $product->category_id;
        }
    }

    if (
        !$productCategoryId &&
        $productId
    ) {

        $product =
            EcommerceProduct::with('category')
                ->find($productId);

        if ($product) {

            $productCategoryId =
                $product->category_id;
        }
    }

    $order->items()->create([

        'product_id' =>
            $productId,

        'product_category_id' =>
            $productCategoryId,

        'product_name' =>
            $item['product_name'],

        'product_sku' =>
            $item['product_sku'] ?? null,

        'qty' =>
            (int) ($item['qty'] ?? 1),

        'price' =>
            (float) ($item['price'] ?? 0),

        'total_price' =>
            (float) ($item['total_price'] ?? 0),

        'design_status' =>
            'menunggu_desain',

        'production_status' =>
            'belum_produksi',

        'notes' =>
            $item['notes'] ?? null,
    ]);
}

/*
|--------------------------------------------------------------------------
| SAVE IMPORT HISTORY
|--------------------------------------------------------------------------
*/

$order->addHistory(
    $importActivityType->id,
    $order->order_status,
    null,
    'Order imported into production.',
);

$imported++;





            }
        });

        return response()->json([
            'success' => true,

            'message' =>
                'Import order selesai.',

            'summary' => [
                'total' =>
                    count($validated['orders']),

                'imported' =>
                    $imported,

                'skipped' =>
                    $skipped,
            ],

            'errors' =>
                $errors,
        ]);
    }

    /**
     * POST /api/ecommerce/orders/import-resi
     *
     * IMPORT RESI
     */
    public function importResi(Request $request)
    {
        $validated = $request->validate([
            'pdf' => [
                'required',
                'file',
                'mimes:pdf',
                'max:51200',
            ],

            'rows' => [
                'required',
                'array',
                'min:1',
            ],

            'rows.*.order_number' => [
                'required',
                'string',
                'max:100',
            ],

            'rows.*.courier' => [
                'nullable',
                'string',
                'max:100',
            ],

            'rows.*.resi' => [
                'required',
                'string',
                'max:100',
            ],

            'rows.*.page' => [
                'nullable',
                'integer',
                'min:1',
            ],
        ]);

        $updated = 0;
        $skipped = 0;
        $errors = [];

        /*
        |--------------------------------------------------------------------------
        | SIMPAN PDF ASLI
        |--------------------------------------------------------------------------
        */

        $pdf = $request->file('pdf');

        $folder =
            'import-resi/' .
            now()->format('Y/m');

        $filename =
            'resi-' .
            now()->format('Ymd-His') .
            '-' .
            uniqid() .
            '.pdf';

        $pdfPath = $pdf->storeAs(
            $folder,
            $filename,
            'public'
        );

        /*
        |--------------------------------------------------------------------------
        | UPDATE ORDER
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $validated,
            $pdfPath,
            &$updated,
            &$skipped,
            &$errors
        ) {

            foreach ($validated['rows'] as $index => $row) {

                $orderNumber = strtoupper(
                    trim(
                        (string) ($row['order_number'] ?? '')
                    )
                );

                $resi = strtoupper(
                    trim(
                        (string) ($row['resi'] ?? '')
                    )
                );

                $courier = strtoupper(
                    trim(
                        (string) ($row['courier'] ?? '')
                    )
                );

                $page = isset($row['page'])
                    ? (int) $row['page']
                    : null;

                /*
                |--------------------------------------------------------------------------
                | VALIDASI
                |--------------------------------------------------------------------------
                */

                if ($orderNumber === '') {

                    $skipped++;

                    $errors[] = [
                        'row' => $index + 2,
                        'order_number' => null,
                        'message' => 'Nomor pesanan kosong.',
                    ];

                    continue;
                }

                if ($resi === '') {

                    $skipped++;

                    $errors[] = [
                        'row' => $index + 2,
                        'order_number' => $orderNumber,
                        'message' => 'Nomor resi kosong.',
                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | CARI ORDER
                |--------------------------------------------------------------------------
                */

                $order = EcommerceOrder::query()
                    ->whereRaw(
                        'UPPER(TRIM(order_number)) = ?',
                        [$orderNumber]
                    )
                    ->first();

                if (!$order) {

                    $skipped++;

                    $errors[] = [
                        'row' => $index + 2,
                        'order_number' => $orderNumber,
                        'resi' => $resi,
                        'message' =>
                            'Pesanan tidak ditemukan di database.',
                    ];

                    continue;
                }

                /*
                |--------------------------------------------------------------------------
                | UPDATE ORDER
                |--------------------------------------------------------------------------
                */

                $order->update([
                    'resi' => $resi,

                    'courier' =>
                        $courier !== ''
                            ? $courier
                            : $order->courier,

                    'resi_pdf_path' => $pdfPath,

                    'resi_pdf_page' => $page,
                ]);

                $updated++;
            }
        });

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,

            'message' =>
                'Import resi berhasil diproses.',

            'summary' => [
                'total' =>
                    count($validated['rows']),

                'updated' =>
                    $updated,

                'skipped' =>
                    $skipped,
            ],

            'pdf' => [
                'path' => $pdfPath,

                'url' =>
                    Storage::disk('public')
                        ->url($pdfPath),
            ],

            'errors' => $errors,
        ]);
    }

    /**
     * PATCH /api/ecommerce/orders/{order}/items/{item}/production-status
     *
     * UPDATE STATUS PRODUKSI ITEM
     */
    public function updateProductionStatus(
        Request $request,
        EcommerceOrder $order,
        $item
    ) {
        $validated = $request->validate([
            'production_status' => [
                'required',
                'string',
                'in:proses_produksi,selesai',
            ],
        ]);

        $newStatus = strtolower(
            trim(
                $validated['production_status']
            )
        );

        /*
        |--------------------------------------------------------------------------
        | CARI ITEM
        |--------------------------------------------------------------------------
        */

        $orderItem = EcommerceOrderItem::query()
            ->where(
                'ecommerce_order_id',
                $order->id
            )
            ->where(
                'id',
                $item
            )
            ->first();

        if (!$orderItem) {

            return response()->json([
                'success' => false,

                'message' =>
                    'Item produk tidak ditemukan pada pesanan ini.',

                'debug' => [
                    'order_id' =>
                        $order->id,

                    'item_id' =>
                        (int) $item,
                ],
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE
        |--------------------------------------------------------------------------
        */

        $updatedItem = DB::transaction(
            function () use (
                $order,
                $orderItem,
                $newStatus
            ) {

                /*
                |--------------------------------------------------------------------------
                | LOCK ITEM
                |--------------------------------------------------------------------------
                */

                $lockedItem =
                    EcommerceOrderItem::query()
                        ->where(
                            'ecommerce_order_id',
                            $order->id
                        )
                        ->where(
                            'id',
                            $orderItem->id
                        )
                        ->lockForUpdate()
                        ->firstOrFail();

                /*
                |--------------------------------------------------------------------------
                | NORMALISASI STATUS
                |--------------------------------------------------------------------------
                */

                $currentStatus =
                    str_replace(
                        [' ', '-'],
                        '_',
                        strtolower(
                            trim(
                                (string)
                                    $lockedItem
                                        ->production_status
                            )
                        )
                    );

                $designStatus =
                    str_replace(
                        [' ', '-'],
                        '_',
                        strtolower(
                            trim(
                                (string)
                                    $lockedItem
                                        ->design_status
                            )
                        )
                    );

                /*
                |--------------------------------------------------------------------------
                | MULAI PRODUKSI
                |--------------------------------------------------------------------------
                */

                if (
                    $newStatus ===
                    'proses_produksi'
                ) {

                    $completedDesignStatuses = [
                        'selesai',
                        'completed',
                        'done',
                        'design_completed',
                    ];

                    if (
                        !in_array(
                            $designStatus,
                            $completedDesignStatuses,
                            true
                        )
                    ) {

                        abort(
                            response()->json([
                                'success' =>
                                    false,

                                'message' =>
                                    'Produksi belum dapat dimulai karena desain item belum selesai.',
                            ], 422)
                        );
                    }

                    $waitingStatuses = [
                        '',
                        'menunggu_produksi',
                        'waiting_production',
                        'pending_production',
                        'belum_produksi',
                        'belum_proses',
                        'belum_dimulai',
                    ];

                    if (
                        !in_array(
                            $currentStatus,
                            $waitingStatuses,
                            true
                        )
                    ) {

                        abort(
                            response()->json([
                                'success' =>
                                    false,

                                'message' =>
                                    'Item tidak berada pada antrean produksi atau sudah diproses.',
                            ], 422)
                        );
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | SELESAIKAN PRODUKSI
                |--------------------------------------------------------------------------
                */

                if (
                    $newStatus ===
                    'selesai'
                ) {

                    $processStatuses = [
                        'proses_produksi',
                        'production_process',
                        'in_production',
                    ];

                    if (
                        !in_array(
                            $currentStatus,
                            $processStatuses,
                            true
                        )
                    ) {

                        abort(
                            response()->json([
                                'success' =>
                                    false,

                                'message' =>
                                    'Hanya item yang sedang dalam proses produksi yang dapat diselesaikan.',
                            ], 422)
                        );
                    }
                }

                /*
                |--------------------------------------------------------------------------
                | UPDATE ITEM
                |--------------------------------------------------------------------------
                */

                $previousStatus =
                    $lockedItem->production_status;

                $lockedItem->production_status =
                    $newStatus;

                $lockedItem->save();

                /*
                |--------------------------------------------------------------------------
                | SAVE HISTORY
                |--------------------------------------------------------------------------
                */

                if ($previousStatus !== $newStatus) {

                    $activityTypeCode = match ($newStatus) {
                        'proses_produksi' => 50,
                        'selesai' => 60,
                        default => null,
                    };

                    if ($activityTypeCode !== null) {

                        $activityType =
                            EcommerceOrderActivityType::query()
                                ->where('code', $activityTypeCode)
                                ->where('is_active', true)
                                ->firstOrFail();

                        $description = match ($newStatus) {
                            'proses_produksi' =>
                                'Production process started.',

                            'selesai' =>
                                'Production process completed.',

                            default =>
                                "Production status changed from {$previousStatus} to {$newStatus}.",
                        };

                        $order->addHistory(
    $activityType->id,
    $newStatus,
    $previousStatus,
    $description,
    null,
    null,
    $lockedItem->id
);
                    }
                }

                return $lockedItem->fresh([
                    'product.category',
                    'category',
                ]);
            }
        );

        /*
        |--------------------------------------------------------------------------
        | UPDATE STATUS ORDER
        |--------------------------------------------------------------------------
        */

        $order->load('items');

        $items = $order->items;

        /*
        |--------------------------------------------------------------------------
        | CEK SEMUA SELESAI
        |--------------------------------------------------------------------------
        */

        $allFinished =
            $items->isNotEmpty() &&
            $items->every(
                function ($item) {
                    return
                        $item->production_status ===
                        'selesai';
                }
            );

        /*
        |--------------------------------------------------------------------------
        | CEK ADA PROSES
        |--------------------------------------------------------------------------
        */

        $hasProcess =
            $items->contains(
                function ($item) {
                    return
                        $item->production_status ===
                        'proses_produksi';
                }
            );

        /*
        |--------------------------------------------------------------------------
        | CEK ADA YANG MENUNGGU
        |--------------------------------------------------------------------------
        */

        $hasWaiting =
            $items->contains(
                function ($item) {

                    return in_array(
                        $item->production_status,
                        [
                            'belum_produksi',
                            'menunggu_produksi',
                        ],
                        true
                    );
                }
            );

        /*
        |--------------------------------------------------------------------------
        | SET STATUS ORDER
        |--------------------------------------------------------------------------
        */

        if ($allFinished) {

            $order->order_status =
                'selesai';

            $order->production_status =
                'selesai';

        } elseif ($hasProcess) {

            $order->order_status =
                'proses_produksi';

            $order->production_status =
                'proses_produksi';

        } elseif ($hasWaiting) {

            $order->order_status =
                'menunggu_produksi';

            $order->production_status =
                'menunggu_produksi';
        }

        $order->save();

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,

            'message' =>
                $newStatus ===
                'proses_produksi'
                    ? 'Produksi berhasil dimulai.'
                    : 'Produksi berhasil diselesaikan.',

            'data' => [
                'order_id' =>
                    $order->id,

                'item_id' =>
                    $updatedItem->id,

                'production_status' =>
                    $updatedItem
                        ->production_status,

                'order_status' =>
                    $order->order_status,

                'item' =>
                    $updatedItem,
            ],
        ]);
    }

    /**
     * POST /api/ecommerce/orders/{order}/cancel
     *
     * BATALKAN ORDER
     */
    public function cancel(
        Request $request,
        EcommerceOrder $order
    ) {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'in:customer_membatalkan,tidak_dibayar,salah_order,stok_tidak_tersedia,marketplace_membatalkan,duplikat_order,lainnya',
            ],

            'note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | JANGAN BATALKAN ORDER YANG SUDAH DIBATALKAN
        |--------------------------------------------------------------------------
        */

        if ($order->order_status === 'dibatalkan') {

            return response()->json([
                'success' => false,
                'message' => 'Pesanan sudah dibatalkan.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | JANGAN BATALKAN ORDER YANG SUDAH SELESAI
        |--------------------------------------------------------------------------
        */

        if ($order->order_status === 'selesai') {

            return response()->json([
                'success' => false,
                'message' =>
                    'Pesanan yang sudah selesai tidak dapat dibatalkan.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | CANCEL ORDER
        |--------------------------------------------------------------------------
        */

        DB::transaction(function () use (
            $order,
            $validated
        ) {

            /*
            |--------------------------------------------------------------------------
            | SIMPAN STATUS SEBELUMNYA
            |--------------------------------------------------------------------------
            */

            $previousOrderStatus =
                $order->order_status;

            /*
            |--------------------------------------------------------------------------
            | UPDATE STATUS ORDER
            |--------------------------------------------------------------------------
            */

            $order->order_status =
                'dibatalkan';

            $order->production_status =
                'dibatalkan';

            /*
            |--------------------------------------------------------------------------
            | LABEL ALASAN
            |--------------------------------------------------------------------------
            */

            $reasonLabels = [

                'customer_membatalkan' =>
                    'Customer membatalkan',

                'tidak_dibayar' =>
                    'Tidak dibayar',

                'salah_order' =>
                    'Salah order',

                'stok_tidak_tersedia' =>
                    'Stok tidak tersedia',

                'marketplace_membatalkan' =>
                    'Marketplace membatalkan',

                'duplikat_order' =>
                    'Duplikat order',

                'lainnya' =>
                    'Lainnya',
            ];

            $reasonText =
                $reasonLabels[
                    $validated['reason']
                ]
                ?? $validated['reason'];

            /*
            |--------------------------------------------------------------------------
            | SIMPAN CATATAN PEMBATALAN
            |--------------------------------------------------------------------------
            */

            $cancelNote =
                "DIBATALKAN\n" .
                "Alasan: {$reasonText}";

            if (
                !empty(
                    $validated['note']
                )
            ) {

                $cancelNote .=
                    "\nCatatan: " .
                    $validated['note'];
            }

            /*
            |--------------------------------------------------------------------------
            | GABUNGKAN NOTES LAMA
            |--------------------------------------------------------------------------
            */

            if (!empty($order->notes)) {

                $cancelNote =
                    $order->notes .
                    "\n\n" .
                    $cancelNote;
            }

            $order->notes =
                $cancelNote;

            $order->save();

            /*
            |--------------------------------------------------------------------------
            | SAVE HISTORY
            |--------------------------------------------------------------------------
            */

            $cancelActivityType =
                EcommerceOrderActivityType::query()
                    ->where('code', 70)
                    ->where('is_active', true)
                    ->firstOrFail();

            $order->addHistory(
    $cancelActivityType->id,
    'dibatalkan',
    $previousOrderStatus,
    'Order cancelled.',
    $validated['reason'],
    $validated['note'] ?? null,
);

            /*
            |--------------------------------------------------------------------------
            | ITEM TIDAK DIUBAH
            |--------------------------------------------------------------------------
            |
            | Item tetap menggunakan status desain/produksi
            | sebelumnya.
            |
            */
        });

        /*
        |--------------------------------------------------------------------------
        | LOAD DATA
        |--------------------------------------------------------------------------
        */

        $order->load([
            'items.product.category',
            'items.category',
            'items.designs',
        ]);

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,

            'message' =>
                'Pesanan berhasil dibatalkan.',

            'data' => $order,
        ]);
    }

    /**
     * DELETE /api/ecommerce/orders/{id}
     *
     * DELETE ORDER
     */
    public function destroy(
        EcommerceOrder $order
    ) {
        $order->delete();

        return response()->json([
            'success' => true,

            'message' =>
                'Order berhasil dihapus.',
        ]);
    }

    /**
     * POST /api/ecommerce/orders/{order}/items/{item}/relink-product
     *
     * Cari ulang Master Produk untuk Order Item.
     */
    public function relinkProduct(
        EcommerceOrder $order,
        EcommerceOrderItem $item
    ) {
        /*
        |--------------------------------------------------------------------------
        | PASTIKAN ITEM MILIK ORDER
        |--------------------------------------------------------------------------
        */

        if (
            $item->ecommerce_order_id !==
            $order->id
        ) {

            return response()->json([
                'success' => false,

                'message' =>
                    'Item tidak sesuai dengan order.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | AMBIL DATA ORDER ITEM
        |--------------------------------------------------------------------------
        */

        $productName =
            trim(
                (string) $item->product_name
            );

        $productSku =
            trim(
                (string) $item->product_sku
            );

        $product = null;

        /*
        |--------------------------------------------------------------------------
        | 1. CARI BERDASARKAN SKU
        |--------------------------------------------------------------------------
        */

        if ($productSku !== '') {

            $product =
                EcommerceProduct::with('category')
                    ->whereRaw(
                        'LOWER(TRIM(sku)) = ?',
                        [
                            strtolower(
                                $productSku
                            )
                        ]
                    )
                    ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | 2. CARI BERDASARKAN NAMA EXACT
        |--------------------------------------------------------------------------
        */

        if (
            !$product &&
            $productName !== ''
        ) {

            $product =
                EcommerceProduct::with('category')
                    ->whereRaw(
                        'LOWER(TRIM(name)) = ?',
                        [
                            strtolower(
                                $productName
                            )
                        ]
                    )
                    ->first();
        }

        /*
        |--------------------------------------------------------------------------
        | 3. CARI BERDASARKAN NAMA YANG DINORMALISASI
        |--------------------------------------------------------------------------
        */

        if (
            !$product &&
            $productName !== ''
        ) {

            $normalizedName =
                preg_replace(
                    '/\s+/',
                    ' ',
                    strtolower(
                        $productName
                    )
                );

            $products =
                EcommerceProduct::with('category')
                    ->whereNotNull('name')
                    ->get();

            foreach (
                $products as $candidate
            ) {

                $candidateName =
                    preg_replace(
                        '/\s+/',
                        ' ',
                        strtolower(
                            trim(
                                $candidate->name
                            )
                        )
                    );

                if (
                    $candidateName ===
                    $normalizedName
                ) {

                    $product =
                        $candidate;

                    break;
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | PRODUK TIDAK DITEMUKAN
        |--------------------------------------------------------------------------
        */

        if (!$product) {

            return response()->json([
                'success' => false,

                'message' =>
                    'Master Produk tidak ditemukan.',

                'data' => [
                    'order_item_id' =>
                        $item->id,

                    'product_name' =>
                        $productName,

                    'product_sku' =>
                        $productSku,
                ],
            ], 404);
        }

        /*
        |--------------------------------------------------------------------------
        | UPDATE ORDER ITEM
        |--------------------------------------------------------------------------
        */

        $item->update([
            'product_id' =>
                $product->id,

            'product_category_id' =>
                $product->category_id,
        ]);

        /*
        |--------------------------------------------------------------------------
        | LOAD RELATION
        |--------------------------------------------------------------------------
        */

        $item->load([
            'product.category',
            'category',
        ]);

        /*
        |--------------------------------------------------------------------------
        | RESPONSE
        |--------------------------------------------------------------------------
        */

        return response()->json([
            'success' => true,

            'message' =>
                'Master Produk berhasil dihubungkan.',

            'data' => $item,
        ]);
    }

    /**
     * GET /api/ecommerce/orders/{order}/resi-pdf
     *
     * VIEW PDF RESI
     */
    public function resiPdf(
        EcommerceOrder $order
    ) {
        if (!$order->resi_pdf_path) {

            return response()->json([
                'success' => false,

                'message' =>
                    'PDF resi belum tersedia.',
            ], 404);
        }

        $disk =
            Storage::disk('public');

        if (
            !$disk->exists(
                $order->resi_pdf_path
            )
        ) {

            return response()->json([
                'success' => false,

                'message' =>
                    'File PDF resi tidak ditemukan di storage.',

                'path' =>
                    $order->resi_pdf_path,
            ], 404);
        }

        $absolutePath =
            $disk->path(
                $order->resi_pdf_path
            );

        return response()->file(
            $absolutePath,
            [
                'Content-Type' =>
                    'application/pdf',

                'Content-Disposition' =>
                    'inline; filename="resi-' .
                    $order->order_number .
                    '.pdf"',

                'Access-Control-Allow-Origin' =>
                    'http://localhost:5174',

                'Access-Control-Allow-Credentials' =>
                    'true',

                'Access-Control-Allow-Methods' =>
                    'GET, OPTIONS',

                'Access-Control-Allow-Headers' =>
                    'Content-Type, Authorization, X-Requested-With',
            ]
        );
    }

/**
 * GET /api/ecommerce/production-items
 *
 * Daftar item yang sedang dalam proses produksi.
 * Pagination dihitung berdasarkan item, bukan order.
 */
public function productionItems(Request $request)
{
    $validated = $request->validate([
        'page' => ['nullable', 'integer', 'min:1'],
        'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        'search' => ['nullable', 'string', 'max:150'],
    ]);

    $query = EcommerceOrderItem::query()
        ->with([
            'order',
            'product.category',
            'category',
        ])
        ->where('production_status', 'proses_produksi')
        ->whereHas('order');

    // Pencarian berdasarkan data item dan order.
    if (!empty($validated['search'])) {
        $search = trim($validated['search']);
        $keyword = "%{$search}%";

        $query->where(function ($q) use ($keyword) {
            $q->where('product_name', 'ilike', $keyword)
                ->orWhere('product_sku', 'ilike', $keyword)
                ->orWhereHas('order', function ($orderQuery) use ($keyword) {
                    $orderQuery
                        ->where('order_number', 'ilike', $keyword)
                        ->orWhere('customer_name', 'ilike', $keyword)
                        ->orWhere('store_name', 'ilike', $keyword)
                        ->orWhere('marketplace', 'ilike', $keyword);
                });
        });
    }

    // Pagination benar-benar pada tabel order items.
    $items = $query
        ->whereHas('order')
        ->orderByDesc('updated_at')
        ->orderByDesc('id')
        ->paginate(
            $validated['per_page'] ?? 10
        );

    /*
     * Bentuk response dibuat kompatibel dengan frontend
     * yang saat ini membaca order.items.
     *
     * Satu baris hasil pagination = satu order item.
     */
    $items->getCollection()->transform(function ($item) {
        $order = $item->order;

        $orderData = $order->toArray();
        $orderData['items'] = [
            $item->toArray(),
        ];

        return $orderData;
    });

    return response()->json([
        'success' => true,
        'message' => 'Data item produksi berhasil diambil.',
        'data' => $items,
    ]);
}

}