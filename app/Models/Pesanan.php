<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $primaryKey = 'pesanan_id';

    public $incrementing = true;

    protected $fillable = [
        'nomor_nota_kustom',
        'pelanggan_id',
        'nama_pemesan',
        'tipe_pelanggan',
        'judul_dokumen',
        'spesifikasi',
        'tenggat_waktu',
        'jenis_pesanan',
        'total_harga',
        'status_pesanan',
        'stok_terpotong',
        'poin_teralokasi',
        'metode_pembayaran',
        'kasir_nama',
        'volume_halaman',
        'kategori_layanan',
        'waktu_pesan',
    ];

    protected $attributes = [
        'stok_terpotong' => false,
        'poin_teralokasi' => false,
    ];

    protected function casts(): array
    {
        return [
            'total_harga' => 'decimal:2',
            'volume_halaman' => 'integer',
            'waktu_pesan' => 'datetime',
            'stok_terpotong' => 'boolean',
            'poin_teralokasi' => 'boolean',
        ];
    }

    public function pelanggan(): BelongsTo
    {
        return $this->belongsTo(Pelanggan::class, 'pelanggan_id', 'pelanggan_id');
    }

    public function detailPesanan(): HasMany
    {
        return $this->hasMany(DetailPesanan::class, 'pesanan_id', 'pesanan_id');
    }

    public function antreanMesin(): HasOne
    {
        return $this->hasOne(AntreanMesin::class, 'pesanan_id', 'pesanan_id');
    }

    /**
     * Scope untuk menyaring hanya pesanan yang sudah sah diakui sebagai pendapatan (tidak dibatalkan & bukan belum_lunas).
     */
    public function scopeTerbayar(Builder $query): Builder
    {
        return $query
            ->where('status_pesanan', '!=', 'dibatalkan')
            ->whereDoesntHave('antreanMesin', function (Builder $q): void {
                $q->whereIn('status_pembayaran', ['belum_lunas', 'belum_bayar']);
            });
    }

    /**
     * Kalkulasi total biaya pesanan berdasarkan volume halaman, harga dasar produk, dan kuantitas (Gambar 4.4 Class Diagram - KF-05).
     */
    public function hitungTotalBiaya(?int $jumlahHalaman = null, ?float $hargaDasar = null, ?int $kuantitas = null): float
    {
        if ($jumlahHalaman !== null && $hargaDasar !== null && $kuantitas !== null) {
            return round(max(1, $jumlahHalaman) * max(0.0, $hargaDasar) * max(1, $kuantitas), 2);
        }

        $this->loadMissing('detailPesanan.produkLayanan');

        $volumeHalaman = max(1, (int) ($this->volume_halaman ?: 1));
        $total = 0.0;

        foreach ($this->detailPesanan as $detail) {
            $hargaItem = (float) ($detail->produkLayanan?->harga_dasar ?? 0);
            $qtyItem = max(1, (int) $detail->kuantitas);
            $subTotal = $hargaItem > 0
                ? ($volumeHalaman * $hargaItem * $qtyItem)
                : (float) $detail->sub_total;
            $total += $subTotal;
        }

        if ($total <= 0) {
            $total = (float) $this->total_harga;
        }

        return round($total, 2);
    }

    public function getNomorNotaAttribute(): string
    {
        if (! empty($this->nomor_nota_kustom)) {
            return $this->nomor_nota_kustom;
        }

        $time = $this->waktu_pesan ?? $this->created_at ?? now();
        $carbon = ($time instanceof CarbonInterface ? $time->copy() : Carbon::parse($time))->timezone('Asia/Jakarta');
        $datePrefix = $carbon->format('ym');

        return '#MF-'.$datePrefix.'-'.str_pad((string) $this->pesanan_id, 3, '0', STR_PAD_LEFT);
    }

    public function getDisplayNameAttribute(): string
    {
        if (! empty($this->nama_pemesan)) {
            return $this->nama_pemesan;
        }

        return $this->pelanggan?->user?->nama ?? 'Pelanggan Gerai';
    }

    public function getDisplayTipeAttribute(): string
    {
        if (! empty($this->tipe_pelanggan) && ! str_contains($this->tipe_pelanggan, 'Order Web')) {
            return $this->tipe_pelanggan;
        }

        if ($this->pelanggan?->kategori_member) {
            return $this->pelanggan->kategori_member;
        }

        return $this->jenis_pesanan === 'online' ? '' : 'Walk-in • Reguler';
    }

    public function getDisplayJudulAttribute(): string
    {
        if (! empty($this->judul_dokumen)) {
            return $this->judul_dokumen;
        }

        $detailFirst = $this->detailPesanan->first();
        if ($detailFirst && $detailFirst->produkLayanan) {
            return $detailFirst->produkLayanan->nama_item.' ('.$detailFirst->kuantitas.' Eks)';
        }

        return 'Dokumen Fotokopi & Cetak';
    }

    public function getDisplaySpesifikasiAttribute(): string
    {
        if (! empty($this->spesifikasi)) {
            return $this->spesifikasi;
        }

        return 'A4 70g • Standard Print';
    }

    public function getDisplayTenggatAttribute(): string
    {
        if (! empty($this->tenggat_waktu)) {
            return $this->tenggat_waktu;
        }

        $time = $this->waktu_pesan ?? $this->created_at ?? now();
        $carbon = ($time instanceof CarbonInterface ? $time->copy() : Carbon::parse($time))->timezone('Asia/Jakarta');

        return $carbon->addMinutes(30)->format('H:i').' WIB';
    }

    public function getKodeNotaWalkInAttribute(): string
    {
        return '#W-'.(1000 + (int) $this->pesanan_id);
    }

    public function getWaktuTransaksiFormatAttribute(): string
    {
        $time = $this->waktu_pesan ?? $this->created_at ?? now();
        $carbon = ($time instanceof CarbonInterface ? $time->copy() : Carbon::parse($time))->timezone('Asia/Jakarta');

        return $carbon->format('H:i').' WIB';
    }

    public function getMetodeBadgeClassAttribute(): string
    {
        $metode = strtolower((string) $this->metode_pembayaran);

        return match ($metode) {
            'qris' => 'bg-sky-50 text-sky-700 border border-sky-200',
            'tunai' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
            'bca', 'edc' => 'bg-indigo-50 text-indigo-700 border border-indigo-200',
            'transfer' => 'bg-slate-100 text-slate-700 border border-slate-200',
            default => 'bg-amber-50 text-amber-700 border border-amber-200',
        };
    }
}
