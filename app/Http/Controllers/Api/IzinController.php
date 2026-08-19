<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Izin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class IzinController extends Controller
{
    /**
     * Get daftar riwayat permohonan izin/cuti.
     * Secara default menampilkan data milik user yang sedang login.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function index(Request $request)
    {
        $userId = auth('api')->id();

        $query = Izin::with(['user.employe.position'])
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc');

        if ($request->has('type')) {
            $query->where('type', $request->query('type')); // izin, cuti, atau sakit
        }

        if ($request->has('status')) {
            $query->where('status', $request->query('status')); // pending, approved, rejected
        }

        $izins = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'Data pengajuan cuti/izin berhasil diambil',
            'data'    => $izins
        ]);
    }

    /**
     * Simpan pengajuan cuti/izin/sakit baru.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type'        => 'required|in:cuti,izin,sakit',
            'start_date'  => 'required|date',
            'end_date'    => 'required|date|after_or_equal:start_date',
            'keterangan'  => 'required|string|max:500',
        ], [
            'type.required'        => 'Tipe pengajuan wajib dipilih (cuti/izin/sakit).',
            'type.in'              => 'Tipe pengajuan tidak valid. Harus cuti, izin, atau sakit.',
            'start_date.required'  => 'Tanggal mulai wajib diisi.',
            'end_date.required'    => 'Tanggal selesai wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'keterangan.required'  => 'Keterangan/alasan pengajuan cuti/izin wajib diisi.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors'  => $validator->errors()
            ], 422);
        }

        $user = auth('api')->user();

        $izin = Izin::create([
            'user_id'    => $user->id,
            'type'       => $request->type,
            'start_date' => $request->start_date,
            'end_date'   => $request->end_date,
            'keterangan' => $request->keterangan,
            'status'     => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan ' . ucfirst($request->type) . ' berhasil dikirim dan menunggu persetujuan.',
            'data'    => $izin
        ], 201);
    }

    /**
     * Detail pengajuan cuti/izin.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        $userId = auth('api')->id();

        $izin = Izin::with(['user.employe.position'])
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$izin) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $izin
        ]);
    }

    /**
     * Batalkan pengajuan (hanya jika masih pending).
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        $userId = auth('api')->id();

        $izin = Izin::where('id', $id)
            ->where('user_id', $userId)
            ->first();

        if (!$izin) {
            return response()->json([
                'success' => false,
                'message' => 'Data pengajuan tidak ditemukan.'
            ], 404);
        }

        if ($izin->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan yang sudah diproses (' . $izin->status . ') tidak dapat dibatalkan.'
            ], 400);
        }

        $izin->delete();

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil dibatalkan.'
        ]);
    }
}

