<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    /** @use HasFactory<\Database\Factories\DocumentFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'name',
        'category',
        'upload_date',
        'size',
        'file_url',
        'storage_path',
        'uploaded_by',
    ];
}
