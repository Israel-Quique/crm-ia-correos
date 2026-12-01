<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DeliveryExpressRate extends Model {
    protected $fillable = ['rate_key','origin','destination','service_mode','min_weight_kg','max_weight_kg','base_price','currency','payload','synced_at'];
    protected $casts = ['payload' => 'array', 'synced_at' => 'datetime'];
}
