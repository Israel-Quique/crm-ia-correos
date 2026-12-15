<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostalClaim extends Model
{
    protected $fillable = [
        'postal_package_id', 'assigned_to', 'claim_number', 'customer_name',
        'customer_phone', 'customer_email', 'scope', 'tracking_number', 'category',
        'priority', 'status', 'description', 'resolution', 'resolved_at',
    ];

    protected $casts = ['resolved_at' => 'datetime'];

    public function package() { return $this->belongsTo(PostalPackage::class, 'postal_package_id'); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
}
