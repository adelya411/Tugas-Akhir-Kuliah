<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackendApi;
use Illuminate\Support\Facades\Session;

class AdminUsersController extends Controller
{
    public function index(BackendApi $api)
    {
        $token = Session::get('backend_token');
        $res = $api->adminGetUsers($token);
        $users = $res['data'] ?? $res ?? [];

        return view('admin.users.index', compact('users'));
    }
}
