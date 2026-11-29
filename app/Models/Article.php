<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $fillable = [
        'news_source_id',
        'title',
        'url',
        'canonical_hash',
        'category',
        'excerpt',
        'content',
        'published_at',
        'editorial_status',
        'importance_score',
        'source_metadata',
    ];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'source_metadata' => 'array',
            'importance_score' => 'integer',
        ];
    }

    public function source()
    {
        return $this->belongsTo(NewsSource::class, 'news_source_id');
    }
}
