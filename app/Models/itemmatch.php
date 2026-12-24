<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemMatch extends Model
{
    protected $table = 'pencocokan_barang';

    protected $fillable = [
        'match_number', 'lost_report_id', 'found_report_id', 'score',
        'score_category', 'score_details', 'status', 'admin_note', 'processed_by',
    ];

    protected function casts(): array
    {
        return ['score_details' => 'array'];
    }

    public function lostReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'laporan_hilang_id');
    }

    public function foundReport(): BelongsTo
    {
        return $this->belongsTo(Report::class, 'laporan_temuan_id');
    }

    public function getMatchNumberAttribute(): string
    {
        return $this->nomor_pencocokan;
    }

    public function setMatchNumberAttribute(string $value): void
    {
        $this->attributes['nomor_pencocokan'] = $value;
    }

    public function getLostReportIdAttribute(): int
    {
        return $this->laporan_hilang_id;
    }

    public function setLostReportIdAttribute(int $value): void
    {
        $this->attributes['laporan_hilang_id'] = $value;
    }

    public function getFoundReportIdAttribute(): int
    {
        return $this->laporan_temuan_id;
    }

    public function setFoundReportIdAttribute(int $value): void
    {
        $this->attributes['laporan_temuan_id'] = $value;
    }

    public function getScoreAttribute(): int
    {
        return (int) $this->skor_kecocokan;
    }

    public function setScoreAttribute(int $value): void
    {
        $this->attributes['skor_kecocokan'] = $value;
    }

    public function getScoreDetailsAttribute(): array
    {
        return json_decode($this->rincian_skor, true, flags: JSON_THROW_ON_ERROR);
    }

    public function setScoreDetailsAttribute(array $value): void
    {
        $this->attributes['rincian_skor'] = json_encode($value, JSON_THROW_ON_ERROR);
    }

    public function getAdminNoteAttribute(): ?string
    {
        return $this->catatan_admin;
    }

    public function setAdminNoteAttribute(?string $value): void
    {
        $this->attributes['catatan_admin'] = $value;
    }

    public function getProcessedByAttribute(): ?int
    {
        return $this->diproses_oleh_admin_id;
    }

    public function setProcessedByAttribute(?int $value): void
    {
        $this->attributes['diproses_oleh_admin_id'] = $value;
    }

    public function getScoreCategoryAttribute(): string
    {
        return match ($this->kategori_kecocokan) {
            'Kecocokan tinggi' => 'High',
            'Kecocokan sedang' => 'Medium',
            default => 'Low',
        };
    }

    public function setScoreCategoryAttribute(string $value): void
    {
        $this->attributes['kategori_kecocokan'] = match ($value) {
            'High' => 'Kecocokan tinggi',
            'Medium' => 'Kecocokan sedang',
            default => 'Kecocokan rendah',
        };
    }

    public function getStatusAttribute(): string
    {
        return match ($this->getRawOriginal('status')) {
            'Disetujui Admin' => 'Approved',
            'Ditolak Admin' => 'Rejected',
            default => 'Recommendation',
        };
    }

    public function setStatusAttribute(string $value): void
    {
        $this->attributes['status'] = match ($value) {
            'Approved' => 'Disetujui Admin',
            'Rejected' => 'Ditolak Admin',
            default => 'Rekomendasi',
        };
    }
}
