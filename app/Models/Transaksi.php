<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaksi extends Model
{
    use HasFactory;

    protected $primaryKey = 'transaksi_id';
    protected $table = 'transaksi'; // ← karena nama tabel singular

    protected $fillable = [
        'user_id',
        'data_penerima',
        'metode_pembayaran',
        'ringkasan_pesanan',
        'status',
        'kode_transaksi'
    ];

    protected $casts = [
        'data_penerima' => 'array',      // otomatis konversi JSON ke array
        'ringkasan_pesanan' => 'array',  // otomatis konversi JSON ke array
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    // Relasi ke user
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }

    // Relasi ke detail_transaksi
    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'transaksi_id', 'transaksi_id');
    }

    // Accessor untuk status dalam bentuk label
    public function getStatusLabelAttribute()
    {
        $labels = [
            'pending' => 'Menunggu Pembayaran',
            'dibayar' => 'Sudah Dibayar',
            'diproses' => 'Sedang Diproses',
            'dikirim' => 'Sedang Dikirim',
            'selesai' => 'Selesai',
            'dibatalkan' => 'Dibatalkan'
        ];

        return $labels[$this->status] ?? $this->status;
    }

    // Helper untuk generate kode transaksi otomatis
    public static function generateKodeTransaksi()
    {
        $prefix = 'INV';
        $date = date('Ymd');
        $lastTransaction = self::whereDate('created_at', today())->count() + 1;

        return $prefix . $date . str_pad($lastTransaction, 4, '0', STR_PAD_LEFT);
    }
}
