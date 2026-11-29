<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class LkMediaFile extends Model
{
    protected $table = 'lk_media_files';

    protected $fillable = [
        'public_id', 'disk', 'path', 'original_name', 'mime_type',
        'size_bytes', 'width', 'height', 'alt_text', 'collection', 'metadata',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'metadata' => 'array',
    ];

    protected $hidden = ['id', 'disk', 'path'];

    public function getPublicUrlAttribute(): string
    {
        return Storage::disk($this->disk)->url($this->path);
    }
}
