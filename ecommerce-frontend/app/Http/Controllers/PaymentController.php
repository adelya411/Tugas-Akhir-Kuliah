<?php

namespace App\Http\Controllers;

use App\Services\BackendApi;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function show($id, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('login')->withErrors('Silakan login ulang.');
        }

        $res = $api->getPaymentDetail($token, $id);

        // bentuk data dari Go: { data: { ... } }
        $data = $res['data'] ?? [];

        // mapping agar cocok dengan blade kamu
        $order = (object) [
            'id'             => $data['order_id'] ?? $id,
            'order_no'        => $data['order_no'] ?? '-',
            'payment_method'  => $data['payment_method'] ?? 'transfer',
            'bank'            => $data['bank'] ?? '',
            'total'           => (int) ($data['total_harga'] ?? 0),
            'pay_until'       => $data['pay_until'] ?? null,
        ];

        $payInfo = $data['pay_info'] ?? [
            'bank' => $order->bank,
            'account_name' => 'MAMI Official',
            'account_no' => '1234567890',
        ];

        return view('payments.show', [
            'order'    => $order,
            'orderNo'  => $order->order_no,
            'payUntil' => $order->pay_until ?? '-',
            'payInfo'  => $payInfo,
        ]);
    }

    // OPTIONAL kalau kamu jadi bikin route payment.confirm
    public function confirm($id, Request $req, BackendApi $api)
    {
        $req->validate([
            'file' => 'required|image|max:2048',
        ]);

        $token = session('backend_token');
        if (!$token) {
            return redirect()->route('login')->withErrors('Silakan login ulang.');
        }

        // endpoint Go kamu pakai field file = "file" (lihat controller Go UploadPaymentProof)
        // tapi BackendApi kamu attach 'proof' -> ini harus disamakan.
        // Paling gampang: ubah BackendApi uploadPaymentProof jadi attach('file', ...)
        $api->uploadPaymentProof($token, $id, $req->file('file'));

        return redirect()->route('payment.show', $id)->with('success', 'Bukti transfer berhasil dikirim.');
    }

    public function getSnap($id, BackendApi $api)
    {
        $token = session('backend_token');
        if (!$token) {
            return response()->json(['error' => 'Silakan login ulang.'], 401);
        }

        try {
            $res = $api->getSnapToken($token, $id);
            return response()->json($res);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
