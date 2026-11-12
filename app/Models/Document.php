<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HasFactory;
    protected $table = 'dokumen';
    protected $fillable = [
        'nama_berkas',      // Title of the document
        'nomor_tanggal',      // Number or identifier of the document
        'file_berkas',  // Path to the uploaded file
    ];
}
