<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminActivity extends Model
{
    protected $table = 'aktivitas_admin';

    protected $fillable = [
        'admin_id', 'admin_name', 'action', 'entity', 'entity_id', 'detail',
    ];

    public $timestamps = false;

    public function getAdminIdAttribute(): ?int
    {
        return $this->admin_id;
    }

    public function setAdminIdAttribute(?int $value): void
    {
        $this->attributes['admin_id'] = $value;
    }

    public function getAdminNameAttribute(): string
    {
        return $this->admin_nama;
    }

    public function setAdminNameAttribute(string $value): void
    {
        $this->attributes['admin_nama'] = $value;
    }

    public function getActionAttribute(): string
    {
        return $this->aksi;
    }

    public function setActionAttribute(string $value): void
    {
        $this->attributes['aksi'] = $value;
    }

    public function getEntityAttribute(): string
    {
        return $this->entitas;
    }

    public function setEntityAttribute(string $value): void
    {
        $this->attributes['entitas'] = $value;
    }

    public function getEntityIdAttribute(): ?int
    {
        return $this->entitas_id;
    }

    public function setEntityIdAttribute(?int $value): void
    {
        $this->attributes['entitas_id'] = $value;
    }
}