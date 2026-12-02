<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackendApi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class AdminPaymentsController extends Controller
{
    public function index(BackendApi $api)
    {
        $token = Session::get('backend_token');
        $res = $api->adminGetPayments($token);
        $payments = $res['data'] ?? $res ?? [];

        // Enrich dengan data shipment dari database
        if (!empty($payments) && is_array($payments)) {
            $orderIds = array_filter(array_map(function($p) {
                return $p['id'] ?? $p['ID'] ?? null;
            }, $payments));

            if (!empty($orderIds)) {
                $shipments = \DB::table('shipments')
                    ->whereIn('order_id', $orderIds)
                    ->whereNull('deleted_at')
                    ->get()
                    ->keyBy('order_id');

                foreach ($payments as &$p) {
                    $oid = $p['id'] ?? $p['ID'] ?? null;
                    $p['shipment'] = ($oid && isset($shipments[$oid])) ? (array)$shipments[$oid] : null;
                }
                unset($p);
            }
        }

        return view('admin.payments.index', compact('payments'));
    }

    public function verify(Request $request, BackendApi $api, $id)
    {
        $data = $request->validate([
            'action' => 'required|in:approve,reject',
            'note' => 'nullable|string|max:200',
        ]);

        $token = Session::get('backend_token');
        try {
            $api->adminVerifyPayment($token, $id, $data['action'], $data['note'] ?? null);
        } catch (\Throwable $e) {
            $payStatus = $data['action'] === 'approve' ? 'paid' : 'failed';
            \DB::table('orders')->where('id', $id)->update([
                'payment_status' => $payStatus,
                'status' => $payStatus,
                'updated_at' => now()
            ]);
            \DB::table('payments')->where('order_id', $id)->update([
                'status' => $payStatus,
                'updated_at' => now()
            ]);
        }

        if ($data['action'] === 'approve') {
            return redirect()->route('admin.payments')
                ->with('status', "Pembayaran Order #{$id} disetujui. Silakan lanjutkan pembuatan shipment untuk pesanan ini.");
        }

        return redirect()->route('admin.payments')->with('status', "Pembayaran Order #{$id} berhasil ditolak.");
    }
}
