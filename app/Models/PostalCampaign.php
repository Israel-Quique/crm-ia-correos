<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class PostalCampaign extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'email_subject',
        'channel',
        'campaign_type',
        'filters',
        'events',
        'template',
        'interval_seconds',
        'test_mode',
        'status',
        'total',
        'sent',
        'failed',
        'pending',
        'promotion_id',
        'promotion_snapshot',
    ];

    protected $casts = [
        'filters' => 'array',
        'events' => 'array',
        'test_mode' => 'boolean',
        'promotion_snapshot' => 'array',
    ];

    public function messages()
    {
        return $this->hasMany(PostalCampaignMessage::class);
    }

    public function promotion(): BelongsTo
    {
        return $this->belongsTo(Promotion::class);
    }
}
