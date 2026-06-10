<?php

namespace App\Exports;

use App\Models\Order;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class OrdersExport implements FromCollection, WithHeadings, WithMapping
{
    /**
    * @return \Illuminate\Support\Collection
    */
    public function collection()
    {
        return Order::with(['user', 'orderItems.ticketType.concert', 'payment'])->get();
    }

    /**
     * @return array
     */
    public function headings(): array
    {
        return [
            'ID Order',
            'Kode Order',
            'Nama Customer',
            'Email Customer',
            'Total Harga',
            'Status',
            'Metode Pembayaran',
            'Tanggal Pembelian'
        ];
    }

    /**
     * @param mixed $order
     * @return array
     */
    public function map($order): array
    {
        return [
            $order->id,
            $order->order_code,
            $order->user->name ?? '-',
            $order->user->email ?? '-',
            'Rp ' . number_format($order->total_price, 0, ',', '.'),
            strtoupper($order->status),
            $order->payment->method ?? '-',
            $order->created_at->format('d-m-Y H:i:s'),
        ];
    }
}
