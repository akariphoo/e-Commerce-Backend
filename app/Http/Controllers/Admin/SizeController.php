<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Size;
use Illuminate\Http\Request;

class SizeController extends Controller
{
    public function index()
    {
        $sizes = Size::orderBy('id', 'asc')->get();

        return response()->json([
            'status' => 200,
            'data' => $sizes
        ], 200);
    }
}
