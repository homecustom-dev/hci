<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryTransaction;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DeliveryNoteController extends Controller
{
    /**
     * Membuat PDF surat jalan mutasi.
     */
    public function show(InventoryTransaction $transaction): Response
    {
        abort_unless(
            $transaction->type === 'transfer',
            404,
            'Transaksi bukan mutasi stok.'
        );

        abort_unless(
            $transaction->status === 'posted',
            422,
            'Surat jalan hanya tersedia setelah pengiriman diposting.'
        );

        $transaction->load([
            'sourceLocation.area',
            'sourceLocation.branch',
            'destinationLocation.area',
            'destinationLocation.branch',
            'createdBy',
            'postedBy',
            'receivedBy',
            'items.product',
        ]);

        $pdf = Pdf::loadView(
            'inventory.delivery-note',
            ['transaction' => $transaction]
        )->setPaper('a4', 'portrait');

        $filename = 'Surat-Jalan-' .
            $transaction->transaction_number . '.pdf';

        return $pdf->stream($filename);
    }
}