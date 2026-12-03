<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentSequence extends Model
{
    public const TYPE_INVOICE = 'invoice';
    public const TYPE_ORDER = 'order';

    protected $table = 'document_sequences';

    protected $fillable = ['sequence_type', 'prefix', 'last_number'];

    protected $casts = ['last_number' => 'integer'];
}
