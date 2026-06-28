<?php

namespace App\Models\Wms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class WmPrinter extends Model
{
   use HasFactory;

    protected $table = 'core_printer';

    protected $fillable = [
        'printer_name',
        'address',
        'phone',
        'email',
        'isactive',
        'createdby',
        'updatedby',
        'created_at',

    ];

 
}
