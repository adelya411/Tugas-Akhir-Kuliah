<?php

namespace App\Http\Controllers;

class ChatController extends Controller
{
    public function seller($id)
    {
        // dummy daftar percakapan
        $threads = collect(range(1, 6))->map(fn($i) => [
            'id' => $i,
            'name' => 'Abang Sayur',
            'time' => '13.40',
            'preview' => 'Masih tersedia prod...',
            'avatar' => asset('pictures/Logo.png'),
            'active' => ($i === 1),
        ]);

        // dummy pesan
        $messages = [
            ['from' => 'seller', 'text' => 'Terima kasih sudah menghubungi Toko abang Sayur. Ada yang bisa kami bantu?', 'time' => '13.40'],
            ['from' => 'me', 'text' => 'Masih ada produk ini, atau sudah habis?', 'time' => '13.40'],
        ];

        $seller = [
            'id' => $id,
            'name' => 'Abang Sayur',
            'status' => 'Online',
        ];

        return view('chat.seller', compact('threads', 'messages', 'seller'));
    }
}
