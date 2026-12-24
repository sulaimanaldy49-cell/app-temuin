<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kategori_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->string('slug')->unique();
            $table->text('deskripsi')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('laporan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_laporan')->unique();
            $table->string('jenis');
            $table->string('nama_barang');
            $table->foreignId('kategori_id')->constrained('kategori_barang')->restrictOnDelete();
            $table->text('foto_url')->nullable();
            $table->string('warna');
            $table->text('deskripsi');
            $table->text('ciri_khusus');
            $table->string('lokasi');
            $table->string('tanggal_kejadian');
            $table->string('nama_pelapor');
            $table->string('whatsapp_pelapor');
            $table->string('email_pelapor');
            $table->string('status')->default('Pending');
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('disetujui_oleh_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('archive_expires_at')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->timestamps();
            $table->index(['jenis', 'status', 'is_archived'], 'idx_laporan_jenis_status_arch');
            $table->index('kategori_id', 'idx_laporan_kategori');
            $table->index('tanggal_kejadian', 'idx_laporan_tanggal');
        });

        Schema::create('pengajuan_klaim', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_klaim')->unique();
            $table->foreignId('laporan_id')->constrained('laporan_barang')->cascadeOnDelete();
            $table->string('nama_pengklaim');
            $table->string('whatsapp_pengklaim');
            $table->string('email_pengklaim');
            $table->text('alasan_klaim');
            $table->text('deskripsi_ciri');
            $table->text('bukti_kepemilikan');
            $table->text('foto_bukti_url');
            $table->boolean('pernyataan_benar')->default(true);
            $table->string('status')->default('Pending');
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diproses_oleh_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index('laporan_id', 'idx_klaim_laporan');
            $table->index('status', 'idx_klaim_status');
        });

        Schema::create('pencocokan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_pencocokan')->unique();
            $table->foreignId('laporan_hilang_id')->constrained('laporan_barang')->cascadeOnDelete();
            $table->foreignId('laporan_temuan_id')->constrained('laporan_barang')->cascadeOnDelete();
            $table->integer('skor_kecocokan');
            $table->string('kategori_kecocokan');
            $table->text('rincian_skor');
            $table->string('status')->default('Rekomendasi');
            $table->text('catatan_admin')->nullable();
            $table->foreignId('diproses_oleh_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->index('laporan_hilang_id', 'idx_pencocokan_hilang');
            $table->index('laporan_temuan_id', 'idx_pencocokan_temuan');
        });

        Schema::create('verifikasi_serah_terima', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_serah_terima')->unique();
            $table->foreignId('klaim_id')->unique()->constrained('pengajuan_klaim')->cascadeOnDelete();
            $table->foreignId('laporan_id')->constrained('laporan_barang')->cascadeOnDelete();
            $table->string('status')->default('Menunggu Verifikasi');
            $table->string('tanggal_serah_terima')->nullable();
            $table->text('foto_dokumentasi_url')->nullable();
            $table->string('nama_penyerah')->nullable();
            $table->string('nama_penerima')->nullable();
            $table->text('catatan_admin')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->foreignId('diverifikasi_oleh_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('archive_expires_at')->nullable();
            $table->timestamps();
            $table->index('status', 'idx_serah_terima_status');
            $table->index('laporan_id', 'idx_serah_terima_laporan');
        });

        Schema::create('aktivitas_admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('admin_nama');
            $table->string('aksi');
            $table->string('entitas');
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->text('detail');
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aktivitas_admin');
        Schema::dropIfExists('verifikasi_serah_terima');
        Schema::dropIfExists('pencocokan_barang');
        Schema::dropIfExists('pengajuan_klaim');
        Schema::dropIfExists('laporan_barang');
        Schema::dropIfExists('kategori_barang');
    }
};
