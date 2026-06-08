<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Produk extends Model
{
    use HasFactory;

    protected $primaryKey = 'produk_id';
    protected $table = 'produks';

    protected $fillable = [
        'nama_produk',
        'deskripsi',
        'harga',
        'stok',
        'ukuran',
        'gambar',
        'kategori'
    ];

    protected $casts = [
        'harga' => 'decimal:2',
        'stok' => 'integer'
    ];

    public function getUkuranLabelAttribute()
    {
        $labels = [
            'S' => 'Small',
            'M' => 'Medium',
            'L' => 'Large',
            'XL' => 'Extra Large'
        ];

        return $labels[$this->ukuran] ?? $this->ukuran;
    }

    public function detailTransaksis()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_id', 'produk_id');
    }
}
