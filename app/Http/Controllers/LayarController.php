<?php

namespace App\Http\Controllers;

use App\Support\DataLayar;
use App\Support\MuatUlangLayar;
use App\Support\StatusLayar;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Halaman layar video wall dan endpoint JSON yang dibacanya. Endpoint memakai grup middleware `api`
 * (tanpa session dan CSRF), supaya halaman yang menyala berhari-hari tidak pernah kedaluwarsa.
 */
class LayarController extends Controller
{
    /**
     * Halaman layar tidak boleh disimpan peramban: setelah perintah muat ulang, halaman harus membawa token baru.
     */
    public function tampil(DataLayar $data): Response
    {
        return response()->view('layar', ['awal' => $data->lengkap()])->header('Cache-Control', 'no-store');
    }

    public function data(DataLayar $data): JsonResponse
    {
        return response()->json($data->lengkap())->header('Cache-Control', 'no-store');
    }

    public function versi(DataLayar $data): JsonResponse
    {
        return response()->json($data->ringkas())->header('Cache-Control', 'no-store');
    }

    /**
     * Perintah dari admin, diperiksa layar lebih sering daripada data. Sengaja hanya membaca satu baris.
     * Sekaligus menjadi tanda layar masih terhubung, kecuali panggilan dari pratinjau di Beranda admin.
     */
    public function perintah(Request $request, MuatUlangLayar $muatUlang, StatusLayar $status): JsonResponse
    {
        if (! $request->boolean('pratinjau')) {
            $status->catat((string) $request->ip());
        }

        return response()->json(['muat_ulang' => $muatUlang->token()])->header('Cache-Control', 'no-store');
    }
}
