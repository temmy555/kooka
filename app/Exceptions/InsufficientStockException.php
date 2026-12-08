<?php

namespace App\Exceptions;

use Exception;

// Dilempar App\Services\InventoryService::recordTransaction() ketika transaksi
// `out` akan membuat current_stock negatif — pencatatan manual TETAP butuh
// pagar ini supaya salah ketik jumlah tidak diam-diam membuat stok "minus"
// yang membingungkan di laporan (ERD.md §6, ADMIN-PANEL.md §3.8).
class InsufficientStockException extends Exception
{
    public function __construct(string $message = 'Stok tidak cukup untuk transaksi keluar ini.')
    {
        parent::__construct($message);
    }
}
