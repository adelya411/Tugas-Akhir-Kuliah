<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackendApi;
use Illuminate\Support\Facades\Session;

class AdminDashboardController extends Controller
{
    public function index(BackendApi $api)
    {
        $token = Session::get('backend_token');

        // ambil ringkasan cepat (biar dashboard hidup)
        $users = $api->adminGetUsers($token);
        $payments = $api->adminGetPayments($token);
        $shipments = $api->adminGetShipments($token);
        $ranking = $api->adminGetPetaniRanking($token);

        $usersCount = count($users['data'] ?? $users ?? []);
        $paymentsCount = count($payments['data'] ?? $payments ?? []);
        $shipmentsCount = count($shipments['data'] ?? $shipments ?? []);
        $rankingCount = count($ranking['data'] ?? $ranking ?? []);

        return view('admin.dashboard', compact(
            'usersCount','paymentsCount','shipmentsCount','rankingCount'
        ));
    }
}
