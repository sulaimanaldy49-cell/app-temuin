<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $table = 'kategori_barang';

    protected $fillable = ['name', 'slug', 'description'];

    public $timestamps = false;

    protected $casts = ['created_at' => 'datetime'];

    public function reports(): HasMany
    {
        return $this->hasMany(Report::class, 'kategori_id');
    }

    public function getNameAttribute(): string
    {
        return $this->nama;
    }

    public function setNameAttribute(string $value): void
    {
        $this->attributes['nama'] = $value;
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->deskripsi;
    }

    public function setDescriptionAttribute(?string $value): void
    {
        $this->attributes['deskripsi'] = $value;
    }
}
