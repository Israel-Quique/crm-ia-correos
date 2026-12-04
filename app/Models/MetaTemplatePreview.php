<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetaTemplatePreview extends Model
{
    protected $fillable = [
        'template_id',
        'template_name',
        'image_path',
        'mime_type',
    ];
}
