<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DmDeletionRequest extends Model
{
    protected $table = 'dm_deletion_requests';

    protected $fillable = ['delivery_man_id', 'status', 'note'];

    public function deliveryMan(): BelongsTo
    {
        return $this->belongsTo(DeliveryMan::class)->withoutGlobalScopes();
    }
}
