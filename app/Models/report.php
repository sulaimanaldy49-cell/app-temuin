<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Report extends Model
{
    protected $table = 'laporan_barang';

    protected $fillable = [
        'report_number', 'type', 'item_name', 'category_id', 'photo_path', 'color',
        'description', 'special_marks', 'location', 'incident_date', 'reporter_name',
        'reporter_whatsapp', 'reporter_email', 'status', 'rejection_reason',
        'approved_by', 'verified_at', 'archive_expires_at', 'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_kejadian' => 'date',
            'verified_at' => 'datetime',
            'archive_expires_at' => 'datetime',
            'is_archived' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'kategori_id');
    }

    public function getReportNumberAttribute(): string
    {
        return $this->nomor_laporan;
    }

    public function setReportNumberAttribute(string $value): void
    {
        $this->attributes['nomor_laporan'] = $value;
    }

    public function getTypeAttribute(): string
    {
        return $this->jenis === 'hilang' ? 'lost' : 'found';
    }

    public function setTypeAttribute(string $value): void
    {
        $this->attributes['jenis'] = $value === 'lost' ? 'hilang' : 'temuan';
    }

    public function getItemNameAttribute(): string
    {
        return $this->nama_barang;
    }

    public function setItemNameAttribute(string $value): void
    {
        $this->attributes['nama_barang'] = $value;
    }

    public function getCategoryIdAttribute(): int
    {
        return $this->kategori_id;
    }

    public function setCategoryIdAttribute(int $value): void
    {
        $this->attributes['kategori_id'] = $value;
    }

    public function getPhotoPathAttribute(): ?string
    {
        return $this->foto_url;
    }

    public function setPhotoPathAttribute(?string $value): void
    {
        $this->attributes['foto_url'] = $value;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_path) {
            return null;
        }

        if (str_starts_with($this->photo_path, '/assets/') || str_starts_with($this->photo_path, '/uploads/')) {
            return asset($this->photo_path);
        }

        if (str_starts_with($this->photo_path, '/src/assets/')) {
            return asset(str_replace('/src/assets/', '/assets/', $this->photo_path));
        }

        return Storage::url($this->photo_path);
    }

    public function getColorAttribute(): string
    {
        return $this->warna;
    }

    public function setColorAttribute(string $value): void
    {
        $this->attributes['warna'] = $value;
    }

    public function getDescriptionAttribute(): string
    {
        return $this->deskripsi;
    }

    public function setDescriptionAttribute(string $value): void
    {
        $this->attributes['deskripsi'] = $value;
    }

    public function getSpecialMarksAttribute(): string
    {
        return $this->ciri_khusus;
    }

    public function setSpecialMarksAttribute(string $value): void
    {
        $this->attributes['ciri_khusus'] = $value;
    }

    public function getLocationAttribute(): string
    {
        return $this->lokasi;
    }

    public function setLocationAttribute(string $value): void
    {
        $this->attributes['lokasi'] = $value;
    }

    public function getIncidentDateAttribute(): mixed
    {
        return $this->tanggal_kejadian;
    }

    public function setIncidentDateAttribute(mixed $value): void
    {
        $this->attributes['tanggal_kejadian'] = $value;
    }

    public function getReporterNameAttribute(): string
    {
        return $this->nama_pelapor;
    }

    public function setReporterNameAttribute(string $value): void
    {
        $this->attributes['nama_pelapor'] = $value;
    }

    public function getReporterWhatsappAttribute(): string
    {
        return $this->whatsapp_pelapor;
    }

    public function setReporterWhatsappAttribute(string $value): void
    {
        $this->attributes['whatsapp_pelapor'] = $value;
    }

    public function getReporterEmailAttribute(): string
    {
        return $this->email_pelapor;
    }

    public function setReporterEmailAttribute(string $value): void
    {
        $this->attributes['email_pelapor'] = $value;
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->alasan_penolakan;
    }

    public function setRejectionReasonAttribute(?string $value): void
    {
        $this->attributes['alasan_penolakan'] = $value;
    }

    public function getApprovedByAttribute(): ?int
    {
        return $this->disetujui_oleh_admin_id;
    }

    public function setApprovedByAttribute(?int $value): void
    {
        $this->attributes['disetujui_oleh_admin_id'] = $value;
    }

    public function getIsArchivedAttribute(): bool
    {
        return (bool) $this->is_archived;
    }

    public function setIsArchivedAttribute(bool $value): void
    {
        $this->attributes['is_archived'] = $value;
    }

    public function getStatusAttribute(): string
    {
        return match ($this->getRawOriginal('status')) {
            'Disetujui' => 'Approved',
            'Ditolak' => 'Rejected',
            'Dalam Proses' => 'In Process',
            'Selesai' => 'Completed',
            default => 'Pending',
        };
    }

    public function setStatusAttribute(string $value): void
    {
        $this->attributes['status'] = match ($value) {
            'Approved' => 'Disetujui',
            'Rejected' => 'Ditolak',
            'In Process' => 'Dalam Proses',
            'Completed' => 'Selesai',
            default => 'Pending',
        };
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'laporan_id');
    }

    public function handovers(): HasMany
    {
        return $this->hasMany(Handover::class, 'laporan_id');
    }
}
