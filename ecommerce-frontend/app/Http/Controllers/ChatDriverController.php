<?php

namespace App\Http\Controllers;

class ChatDriverController extends Controller
{
    public function show($id)
    {
        $driver = [
            'id' => $id,
            'name' => 'Pratama Surya',
            'status' => 'Online',
        ];

        // UI dummy chat
        $messages = [
            [
                'from' => 'driver',
                'text' => "Hallo ! Pesanan sudah diambil\nMohon untuk ditunggu",
                'time' => '13.52',
            ],
            [
                'from' => 'user',
                'text' => "Hallo ! Antarkan sesuai alamat ya bang",
                'time' => '13.53',
            ],
        ];

        return view('chat.driver', compact('driver', 'messages'));
    }
}
