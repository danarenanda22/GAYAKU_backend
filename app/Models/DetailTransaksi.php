<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailTransaksi extends Model
{
    use HasFactory;

    protected $primaryKey = 'detail_id';
    protected $table = 'detail_transaksi'; // ← karena nama tabel singular

    protected $fillable = [
        'transaksi_id',
        'produk_id',
        'harga',
        'jumlah',
        'subtotal'
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'jumlah' => 'integer'
    ];

    // Relasi ke transaksi
    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id', 'transaksi_id');
    }

    // Relasi ke produk
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id', 'produk_id');
    }

    // Event: sebelum create, hitung subtotal otomatis
    protected static function booted()
    {
        static::creating(function ($detail) {
            $detail->subtotal = $detail->harga * $detail->jumlah;
        });
    }
}
