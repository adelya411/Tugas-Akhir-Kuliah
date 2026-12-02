<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;

class AdminShipmentsController extends Controller
{
    public function index(Request $request, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('admin.login');
        }

        $filterStatus = $request->query('status');
        $prefillOrderId = $request->query('order_id');

        // 1. Ambil daftar pesanan yang sudah berstatus PAID tetapi BELUM dibuatkan shipment oleh admin
        $waitingOrders = DB::table('orders')
            ->leftJoin('shipments', function ($join) {
                $join->on('orders.id', '=', 'shipments.order_id')
                     ->whereNull('shipments.deleted_at');
            })
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->whereNull('shipments.id')
            ->whereNull('orders.deleted_at')
            ->where(function ($q) {
                $q->where('orders.payment_status', 'paid')
                  ->orWhere('orders.status', 'paid');
            })
            ->select(
                'orders.id',
                'orders.order_no',
                'orders.total_harga',
                'orders.alamat_kirim',
                'orders.status as order_status',
                'orders.payment_status',
                'orders.created_at',
                'users.nama_lengkap as customer_name',
                'users.no_telepon'
            )
            ->orderByDesc('orders.id')
            ->get();

        // Enrich items untuk setiap pesanan yang menunggu shipment
        foreach ($waitingOrders as $wo) {
            $wo->items = DB::table('order_items')
                ->join('products', 'order_items.product_id', '=', 'products.id')
                ->where('order_items.order_id', $wo->id)
                ->select('products.nama', 'order_items.jumlah', 'order_items.harga')
                ->get();
        }

        // 2. Ambil daftar shipment yang sudah dibuat
        $query = DB::table('shipments')
            ->join('orders', 'shipments.order_id', '=', 'orders.id')
            ->leftJoin('users', 'orders.user_id', '=', 'users.id')
            ->whereNull('shipments.deleted_at')
            ->select(
                'shipments.id',
                'shipments.order_id',
                'shipments.kurir',
                'shipments.resi',
                'shipments.status as shipment_status',
                'shipments.created_at as shipment_created_at',
                'orders.order_no',
                'orders.total_harga',
                'orders.alamat_kirim',
                'orders.status as order_status',
                'users.nama_lengkap as customer_name',
                'users.no_telepon'
            )
            ->orderByDesc('shipments.id');

        if ($filterStatus && in_array($filterStatus, ['diproses', 'dikirim', 'sampai', 'gagal'])) {
            $query->where('shipments.status', $filterStatus);
        }

        $shipments = $query->get();

        return view('admin.shipments.index', compact('waitingOrders', 'shipments', 'filterStatus', 'prefillOrderId'));
    }

    public function store(Request $request, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('admin.login');
        }

        $data = $request->validate([
            'order_id'       => ['required', 'integer', 'min:1'],
            'kurir'          => ['required', 'string', 'max:50'],
            'resi'           => ['required', 'string', 'max:100'],
            'initial_status' => ['nullable', 'string', 'in:diproses,dikirim'],
        ]);

        $orderId = (int) $data['order_id'];
        $kurir = trim($data['kurir']);
        $resi = trim($data['resi']);
        $initialStatus = $data['initial_status'] ?? 'dikirim';

        $order = DB::table('orders')->where('id', $orderId)->first();
        if (!$order) {
            return back()->withErrors(['order_id' => 'Pesanan dengan ID tersebut tidak ditemukan.'])->withInput();
        }

        // Cek duplikasi resi
        $existingResi = DB::table('shipments')->where('resi', $resi)->whereNull('deleted_at')->first();
        if ($existingResi) {
            return back()->withErrors(['resi' => 'Nomor resi sudah pernah digunakan. Silakan gunakan nomor resi lain.'])->withInput();
        }

        // Cek duplikasi shipment per order
        $existingShipment = DB::table('shipments')->where('order_id', $orderId)->whereNull('deleted_at')->first();
        if ($existingShipment) {
            return back()->withErrors(['order_id' => 'Pesanan ini sudah memiliki data shipment.'])->withInput();
        }

        // Buat data shipment baru
        DB::table('shipments')->insert([
            'order_id'   => $orderId,
            'kurir'      => $kurir,
            'resi'       => $resi,
            'status'     => $initialStatus,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Update status order (jika 'dikirim' -> order status 'shipped', jika 'diproses' -> 'processing')
        $orderNewStatus = $initialStatus === 'dikirim' ? 'shipped' : 'processing';
        DB::table('orders')->where('id', $orderId)->update([
            'status'     => $orderNewStatus,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.shipments')
            ->with('status', "Shipment berhasil dibuat untuk Order #{$order->order_no} ({$kurir} - Resi: {$resi}). Status pesanan kini: " . ucfirst($orderNewStatus) . ".");
    }

    public function updateStatus(Request $request, $id, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('admin.login');
        }

        $data = $request->validate([
            'status' => ['required', 'in:diproses,dikirim,sampai,gagal'],
        ]);

        $status = $data['status'];
        $shipment = DB::table('shipments')->where('id', $id)->first();
        if (!$shipment) {
            return back()->with('error', 'Shipment tidak ditemukan.');
        }

        DB::table('shipments')->where('id', $id)->update([
            'status'     => $status,
            'updated_at' => now(),
        ]);

        // Sinkronisasi status order
        $orderStatusMap = [
            'diproses' => 'processing',
            'dikirim'  => 'shipped',
            'sampai'   => 'completed',
            'gagal'    => 'cancelled',
        ];
        $targetOrderStatus = $orderStatusMap[$status] ?? 'shipped';

        DB::table('orders')->where('id', $shipment->order_id)->update([
            'status'     => $targetOrderStatus,
            'updated_at' => now(),
        ]);

        return redirect()->route('admin.shipments')
            ->with('status', "Status shipment #{$id} berhasil diperbarui menjadi '" . ucfirst($status) . "'. Status pesanan menjadi '" . ucfirst($targetOrderStatus) . "'.");
    }
}
