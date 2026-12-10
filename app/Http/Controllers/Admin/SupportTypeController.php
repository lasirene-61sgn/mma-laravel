<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\AdminPanel;

class SupportTypeController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:support_types,name,NULL,id,admin_id,' . AdminPanel::adminId()]);

        $supportType = SupportType::create([
            'name' => $request->name,
            'admin_id' => AdminPanel::adminId(), // Assign the current admin
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Support Type created and added to dropdown.',
            'support_type' => $supportType,
        ], 201);
    }
}