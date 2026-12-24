<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Handover extends Model
{
    protected $table = 'verifikasi_serah_terima';

    protected $fillable = [
        'handover_number', 'claim_id', 'report_id', 'status', 'handover_date',
        'documentation_photo_path', 'giver_name', 'recipient_name', 'admin_note',
        'rejection_reason', 'verified_by', 'verified_at', 'archive_expires_at',
    ];

    protected function casts(): array
    {
        return [
            'handover_date' => 'date',
            'verified_at' => 'datetime',
            'archive_expires_at' => 'datetime',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class, 'klaim_id');
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'laporan_id');
    }

    public function getHandoverNumberAttribute(): string
    {
        return $this->nomor_serah_terima;
    }

    public function setHandoverNumberAttribute(string $value): void
    {
        $this->attributes['nomor_serah_terima'] = $value;
    }

    public function getClaimIdAttribute(): int
    {
        return $this->klaim_id;
    }

    public function setClaimIdAttribute(int $value): void
    {
        $this->attributes['klaim_id'] = $value;
    }

    public function getReportIdAttribute(): int
    {
        return $this->laporan_id;
    }

    public function setReportIdAttribute(int $value): void
    {
        $this->attributes['laporan_id'] = $value;
    }

    public function getHandoverDateAttribute(): mixed
    {
        return $this->tanggal_serah_terima;
    }

    public function setHandoverDateAttribute(mixed $value): void
    {
        $this->attributes['tanggal_serah_terima'] = $value;
    }

    public function getDocumentationPhotoPathAttribute(): ?string
    {
        return $this->foto_dokumentasi_url;
    }

    public function setDocumentationPhotoPathAttribute(?string $value): void
    {
        $this->attributes['foto_dokumentasi_url'] = $value;
    }

    public function getDocumentationPhotoUrlAttribute(): ?string
    {
        if (! $this->documentation_photo_path) {
            return null;
        }

        if (str_starts_with($this->documentation_photo_path, '/assets/') || str_starts_with($this->documentation_photo_path, '/uploads/')) {
            return asset($this->documentation_photo_path);
        }

        if (str_starts_with($this->documentation_photo_path, '/src/assets/')) {
            return asset(str_replace('/src/assets/', '/assets/', $this->documentation_photo_path));
        }

        return Storage::url($this->documentation_photo_path);
    }

    public function getGiverNameAttribute(): ?string
    {
        return $this->nama_penyerah;
    }

    public function setGiverNameAttribute(?string $value): void
    {
        $this->attributes['nama_penyerah'] = $value;
    }

    public function getRecipientNameAttribute(): ?string
    {
        return $this->nama_penerima;
    }

    public function setRecipientNameAttribute(?string $value): void
    {
        $this->attributes['nama_penerima'] = $value;
    }

    public function getAdminNoteAttribute(): ?string
    {
        return $this->catatan_admin;
    }

    public function setAdminNoteAttribute(?string $value): void
    {
        $this->attributes['catatan_admin'] = $value;
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->alasan_penolakan;
    }

    public function setRejectionReasonAttribute(?string $value): void
    {
        $this->attributes['alasan_penolakan'] = $value;
    }

    public function getVerifiedByAttribute(): ?int
    {
        return $this->diverifikasi_oleh_admin_id;
    }

    public function setVerifiedByAttribute(?int $value): void
    {
        $this->attributes['diverifikasi_oleh_admin_id'] = $value;
    }

    public function getStatusAttribute(): string
    {
        return match ($this->getRawOriginal('status')) {
            'Terverifikasi' => 'Verified',
            'Ditolak' => 'Rejected',
            default => 'Awaiting Verification',
        };
    }

    public function setStatusAttribute(string $value): void
    {
        $this->attributes['status'] = match ($value) {
            'Verified' => 'Terverifikasi',
            'Rejected' => 'Ditolak',
            default => 'Menunggu Verifikasi',
        };
    }
}
