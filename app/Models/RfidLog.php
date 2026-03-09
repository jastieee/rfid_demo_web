<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RfidLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'method',
        'headers',
        'raw_body',
        'json_body',
        'form_body',
    ];

    protected $casts = [
        'json_body' => 'array',
        'form_body' => 'array',
        'headers' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get RFID tags from json_body
     */
    public function getTags()
    {
        if (!is_array($this->json_body)) {
            return [];
        }

        $tags = [];
        foreach ($this->json_body as $tag) {
            if (isset($tag['data']['idHex'])) {
                $tags[] = [
                    'idHex' => $tag['data']['idHex'],
                    'antenna' => $tag['data']['antenna'] ?? null,
                    'timestamp' => $this->created_at,
                ];
            }
        }

        return $tags;
    }

    /**
     * Scope to get only logs with valid JSON body
     */
    public function scopeWithValidJson($query)
    {
        return $query->whereNotNull('json_body');
    }

    /**
     * Scope to get recent logs
     */
    public function scopeRecent($query, $limit = 100)
    {
        return $query->orderBy('created_at', 'desc')->limit($limit);
    }
}