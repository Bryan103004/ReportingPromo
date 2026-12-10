<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserSpreadsheet extends Model
{
    use HasFactory;

    // Pastikan ini menggunakan kurung siku [ ], BUKAN tanda kutip saja
    protected $fillable = [
        'user_id',
        'title',
        'spreadsheet_id',
        'source_type',
    ];
}
