<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('anggota_pokmas', function (Blueprint $table) {
            $table->id();
            $table->string('nama',30);
            $table->string('NIK',16); // NIK field is unique
            $table->enum('jabatan', ['Ketua', 'Pengawas', 'Sekretaris', 'Persiapan', 'Bendahara', 'Penjamah Makanan', 'Juru Masak', 'Petugas Pembersih', 'Pengantar Makanan/Kurir']);
            $table->string('alamat',150);
            $table->string('noHp',13);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('anggota_pokmas');
    }
};
