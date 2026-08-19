<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lembur;
use App\Models\Employe;
use App\Models\LemburEmployee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class LemburController extends Controller
{
    /**
     * Get daftar jadwal lembur (status pending / approved / all).
     * Menampilkan jadwal lembur yang dibuat oleh user atau di mana user ditugaskan sebagai karyawan lembur.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $user = auth('api')->user();
        $userId = $user->id;

        $query = Lembur::with([
            'user',
            'lemburEmployees.employe.position'
        ]);

        // Filter user (hanya lembur terkait user kecuali admin role 0)
        if ($user->role !== 0) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhereHas('lemburEmployees', function ($sub) use ($userId) {
                      $sub->where('user_id', $userId);
                  });
            });
        }

        // Filter status: pending, approved, atau rejected (default: jika ada param status)
        if ($request->has('status') && in_array($request->query('status'), ['pending', 'approved', 'rejected'])) {
            $query->where('status', $request->query('status'));
        }

        // Filter tanggal / bulan jika ada
        if ($request->has('tanggal')) {
            $query->where('tanggal', $request->query('tanggal'));
        }

        if ($request->has('bulan')) {
            $query->whereMonth('tanggal', $request->query('bulan'));
        }

        if ($request->has('tahun')) {
            $query->whereYear('tanggal', $request->query('tahun'));
        }

        $lemburs = $query->orderBy('tanggal', 'desc')
                         ->orderBy('jam_mulai', 'asc')
                         ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data jadwal lembur berhasil diambil',
            'data'    => $lemburs
        ]);
    }

    /**
     * Buat pengajuan lembur baru dari aplikasi mobile.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tanggal'       => 'required|date',
            'jam_mulai'     => 'required',
            'jam_selesai'   => 'required',
            'keterangan'    => 'required|string|max:500',
            'employee_ids'  => 'nullable|array',
            'employee_ids.*'=> 'exists:employes,id',
        ], [
            'tanggal.required'     => 'Tanggal lembur wajib diisi.',
            'jam_mulai.required'   => 'Jam mulai lembur wajib diisi.',
            'jam_selesai.required' => 'Jam selesai lembur wajib diisi.',
            'keterangan.required'  => 'Keterangan atau alasan lembur wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = auth('api')->user();

        $lembur = Lembur::create([
            'user_id'     => $user->id,
            'tanggal'     => $request->tanggal,
            'jam_mulai'   => $request->jam_mulai,
            'jam_selesai' => $request->jam_selesai,
            'keterangan'  => $request->keterangan,
            'status'      => 'pending',
        ]);

        // Simpan karyawan lembur jika disediakan
        if ($request->has('employee_ids') && is_array($request->employee_ids) && count($request->employee_ids) > 0) {
            foreach ($request->employee_ids as $empId) {
                $employee = Employe::find($empId);
                LemburEmployee::create([
                    'lembur_id'  => $lembur->id,
                    'employe_id' => $empId,
                    'user_id'    => $employee ? $employee->user_id : null,
                ]);
            }
        } else {
            // Jika tidak ada array employee_ids, otomatis daftarkan profil employe dari user yang login jika ada
            if ($user->employe) {
                LemburEmployee::create([
                    'lembur_id'  => $lembur->id,
                    'employe_id' => $user->employe->id,
                    'user_id'    => $user->id,
                ]);
            }
        }

        $lembur->load(['user', 'lemburEmployees.employe.position']);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan lembur berhasil dibuat dengan status pending.',
            'data'    => $lembur
        ], 201);
    }

    /**
     * Get detail data jadwal lembur.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $user = auth('api')->user();
        $userId = $user->id;

        $query = Lembur::with([
            'user',
            'lemburEmployees.employe.position'
        ])->where('id', $id);

        if ($user->role !== 0) {
            $query->where(function ($q) use ($userId) {
                $q->where('user_id', $userId)
                  ->orWhereHas('lemburEmployees', function ($sub) use ($userId) {
                      $sub->where('user_id', $userId);
                  });
            });
        }

        $lembur = $query->first();

        if (!$lembur) {
            return response()->json([
                'success' => false,
                'message' => 'Data jadwal lembur tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $lembur
        ]);
    }
}

