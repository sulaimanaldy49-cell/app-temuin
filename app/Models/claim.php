<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class Claim extends Model
{
    protected $table = 'pengajuan_klaim';

    protected $fillable = [
        'claim_number', 'report_id', 'claimant_name', 'claimant_whatsapp',
        'claimant_email', 'claim_reason', 'special_marks', 'ownership_evidence',
        'evidence_photo_path', 'statement_accepted', 'status', 'rejection_reason',
        'processed_by',
    ];

    protected function casts(): array
    {
        return ['statement_accepted' => 'boolean'];
    }

    public function report(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'laporan_id');
    }

    public function handover(): HasOne
    {
        return $this->hasOne(Handover::class, 'klaim_id');
    }

    public function getClaimNumberAttribute(): string
    {
        return $this->nomor_klaim;
    }

    public function setClaimNumberAttribute(string $value): void
    {
        $this->attributes['nomor_klaim'] = $value;
    }

    public function getReportIdAttribute(): int
    {
        return $this->laporan_id;
    }

    public function setReportIdAttribute(int $value): void
    {
        $this->attributes['laporan_id'] = $value;
    }

    public function getClaimantNameAttribute(): string
    {
        return $this->nama_pengklaim;
    }

    public function setClaimantNameAttribute(string $value): void
    {
        $this->attributes['nama_pengklaim'] = $value;
    }

    public function getClaimantWhatsappAttribute(): string
    {
        return $this->whatsapp_pengklaim;
    }

    public function setClaimantWhatsappAttribute(string $value): void
    {
        $this->attributes['whatsapp_pengklaim'] = $value;
    }

    public function getClaimantEmailAttribute(): string
    {
        return $this->email_pengklaim;
    }

    public function setClaimantEmailAttribute(string $value): void
    {
        $this->attributes['email_pengklaim'] = $value;
    }

    public function getClaimReasonAttribute(): string
    {
        return $this->alasan_klaim;
    }

    public function setClaimReasonAttribute(string $value): void
    {
        $this->attributes['alasan_klaim'] = $value;
    }

    public function getSpecialMarksAttribute(): string
    {
        return $this->deskripsi_ciri;
    }

    public function setSpecialMarksAttribute(string $value): void
    {
        $this->attributes['deskripsi_ciri'] = $value;
    }

    public function getOwnershipEvidenceAttribute(): string
    {
        return $this->bukti_kepemilikan;
    }

    public function setOwnershipEvidenceAttribute(string $value): void
    {
        $this->attributes['bukti_kepemilikan'] = $value;
    }

    public function getEvidencePhotoPathAttribute(): string
    {
        return $this->foto_bukti_url;
    }

    public function setEvidencePhotoPathAttribute(string $value): void
    {
        $this->attributes['foto_bukti_url'] = $value;
    }

    public function getEvidencePhotoUrlAttribute(): string
    {
        if (str_starts_with($this->evidence_photo_path, '/assets/') || str_starts_with($this->evidence_photo_path, '/uploads/')) {
            return asset($this->evidence_photo_path);
        }

        if (str_starts_with($this->evidence_photo_path, '/src/assets/')) {
            return asset(str_replace('/src/assets/', '/assets/', $this->evidence_photo_path));
        }

        return Storage::url($this->evidence_photo_path);
    }

    public function getStatementAcceptedAttribute(): bool
    {
        return (bool) $this->pernyataan_benar;
    }

    public function setStatementAcceptedAttribute(bool $value): void
    {
        $this->attributes['pernyataan_benar'] = $value;
    }

    public function getRejectionReasonAttribute(): ?string
    {
        return $this->alasan_penolakan;
    }

    public function setRejectionReasonAttribute(?string $value): void
    {
        $this->attributes['alasan_penolakan'] = $value;
    }

    public function getProcessedByAttribute(): ?int
    {
        return $this->diproses_oleh_admin_id;
    }

    public function setProcessedByAttribute(?int $value): void
    {
        $this->attributes['diproses_oleh_admin_id'] = $value;
    }

    public function getStatusAttribute(): string
    {
        return match ($this->getRawOriginal('status')) {
            'Disetujui' => 'Approved',
            'Ditolak' => 'Rejected',
            'Selesai' => 'Completed',
            default => 'Pending',
        };
    }

    public function setStatusAttribute(string $value): void
    {
        $this->attributes['status'] = match ($value) {
            'Approved' => 'Disetujui',
            'Rejected' => 'Ditolak',
            'Completed' => 'Selesai',
            default => 'Pending',
        };
    }
}
