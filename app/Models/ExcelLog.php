<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExcelLog extends Model
{
    protected $fillable = [
        'transaction_id',
        'export_date',
        'file_path',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'export_date' => 'datetime',
        ];
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
