<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Support\AdminPanel;

class SupportCategoryController extends Controller
{
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255|unique:support_categories,name,NULL,id,admin_id,' . AdminPanel::adminId()]);

        $supportCategory = SupportCategory::create([
            'name' => $request->name,
            'admin_id' => AdminPanel::adminId(), // Assign the current admin
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Support Category created and added to dropdown.',
            'support_category' => $supportCategory,
        ], 201);
    }
}