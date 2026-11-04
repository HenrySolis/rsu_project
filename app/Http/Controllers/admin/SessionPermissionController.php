<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SessionPermissionController extends Controller
{
    public function __invoke(Request $request)
    {
        return response()->json([
            'permissions' => rsu_permission_names(),
        ]);
    }
}
