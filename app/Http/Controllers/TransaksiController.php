<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Models\Produk;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class TransaksiController extends Controller
{
    // Get all transaksi user
    public function index(Request $request)
    {
        $transaksis = Transaksi::with('detailTransaksis.produk')
            ->where('user_id', $request->user()->user_id)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'data' => $transaksis
        ]);
    }

    // Get single transaksi
    public function show(Request $request, $id)
    {
        $transaksi = Transaksi::with('detailTransaksis.produk')
            ->where('user_id', $request->user()->user_id)
            ->where('transaksi_id', $id)
            ->first();

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $transaksi
        ]);
    }

    // Create new transaksi (checkout)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'data_penerima' => 'required|array',
            'data_penerima.nama' => 'required|string',
            'data_penerima.alamat' => 'required|string',
            'data_penerima.no_telp' => 'required|string',
            'metode_pembayaran' => 'required|in:transfer,cod,qris',
            'items' => 'required|array|min:1',
            'items.*.produk_id' => 'required|exists:produks,produk_id',
            'items.*.jumlah' => 'required|integer|min:1',
            'ongkir' => 'nullable|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        DB::beginTransaction();

        try {
            $subtotal = 0;
            $detailItems = [];

            // Hitung subtotal dan cek stok
            foreach ($request->items as $item) {
                $produk = Produk::find($item['produk_id']);

                if ($produk->stok < $item['jumlah']) {
                    throw new \Exception("Stok {$produk->nama_produk} tidak mencukupi");
                }

                $harga = $produk->harga;
                $subtotalItem = $harga * $item['jumlah'];
                $subtotal += $subtotalItem;

                $detailItems[] = [
                    'produk_id' => $item['produk_id'],
                    'harga' => $harga,
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $subtotalItem
                ];
            }

            $ongkir = $request->ongkir ?? 0;
            $total = $subtotal + $ongkir;

            // Buat transaksi
            $transaksi = Transaksi::create([
                'user_id' => $request->user()->user_id,
                'data_penerima' => $request->data_penerima,
                'metode_pembayaran' => $request->metode_pembayaran,
                'ringkasan_pesanan' => [
                    'total_barang' => count($request->items),
                    'subtotal' => $subtotal,
                    'ongkir' => $ongkir,
                    'total' => $total
                ],
                'status' => 'pending',
                'kode_transaksi' => Transaksi::generateKodeTransaksi()
            ]);

            // Buat detail transaksi
            foreach ($detailItems as $item) {
                DetailTransaksi::create([
                    'transaksi_id' => $transaksi->transaksi_id,
                    'produk_id' => $item['produk_id'],
                    'harga' => $item['harga'],
                    'jumlah' => $item['jumlah'],
                    'subtotal' => $item['subtotal']
                ]);

                // Kurangi stok produk
                $produk = Produk::find($item['produk_id']);
                $produk->decrement('stok', $item['jumlah']);
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dibuat',
                'data' => $transaksi->load('detailTransaksis.produk')
            ], 201);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    // Update status transaksi
    public function updateStatus(Request $request, $id)
    {
        $transaksi = Transaksi::where('transaksi_id', $id)->first();

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,dibayar,diproses,dikirim,selesai,dibatalkan'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        $transaksi->update(['status' => $request->status]);

        return response()->json([
            'success' => true,
            'message' => 'Status transaksi berhasil diupdate',
            'data' => $transaksi
        ]);
    }

    // Get all transaksi (admin only)
    public function adminIndex(Request $request)
    {
        $transaksis = Transaksi::with(['user', 'detailTransaksis.produk'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data' => $transaksis
        ]);
    }

    // Cancel transaksi
    public function cancel(Request $request, $id)
    {
        $transaksi = Transaksi::where('transaksi_id', $id)
            ->where('user_id', $request->user()->user_id)
            ->first();

        if (!$transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        if ($transaksi->status != 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak dapat dibatalkan karena sudah diproses'
            ], 400);
        }

        DB::beginTransaction();

        try {
            // Kembalikan stok
            foreach ($transaksi->detailTransaksis as $detail) {
                $produk = Produk::find($detail->produk_id);
                $produk->increment('stok', $detail->jumlah);
            }

            $transaksi->update(['status' => 'dibatalkan']);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil dibatalkan',
                'data' => $transaksi
            ]);

        } catch (\Exception $e) {
            DB::rollback();

            return response()->json([
                'success' => false,
                'message' => 'Gagal membatalkan transaksi'
            ], 500);
        }
    }
}
