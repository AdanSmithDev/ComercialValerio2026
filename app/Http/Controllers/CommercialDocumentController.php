<?php

namespace App\Http\Controllers;

use App\Actions\Documents\CommercialDocuments;
use Illuminate\Http\Response;

class CommercialDocumentController extends Controller
{
    public function receipt(int $transaction, CommercialDocuments $documents): Response
    {
        return $this->pdfResponse($documents->receipt($transaction), "comprobante-$transaction.pdf");
    }

    public function purchaseOrder(int $order, int $version, CommercialDocuments $documents): Response
    {
        return $this->pdfResponse($documents->purchaseOrder($order, $version), "orden-$order-v$version.pdf");
    }

    private function pdfResponse(string $bytes, string $filename): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
