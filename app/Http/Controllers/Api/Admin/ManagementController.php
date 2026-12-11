<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\AkunResource;
use App\Models\Akun;
use App\Support\Phone;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

/**
 * Management (pimpinan) accounts: read-only monitoring of every data set.
 */
class ManagementController extends Controller
{
    use ApiResponse;

    public function index()
    {
        $akun = Akun::where('role', 'management')->orderBy('nama')->get();

        return $this->success(AkunResource::collection($akun), 'Management accounts retrieved successfully');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'username' => 'required|string|max:255|unique:tb_akun,username',
            'password' => 'required|string|min:6',
            'nama' => 'nullable|string|max:255',
            'no_telp' => 'nullable|string|max:20',
        ]);

        $akun = Akun::create([
            ...$validated,
            'no_telp' => isset($validated['no_telp']) ? Phone::normalize($validated['no_telp']) : null,
            'role' => 'management',
        ]);

        return $this->success(new AkunResource($akun), 'Management account created successfully', 201);
    }
}
