<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pengguna', 'pemasok_id')) {
            Schema::table('pengguna', function (Blueprint $table) {
                $table->unsignedInteger('pemasok_id')->nullable()->after('peran');
                $table->index('pemasok_id');
            });
        }

        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengguna MODIFY peran ENUM('pemilik','kasir','admin_gudang','pemasok') NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE pengguna MODIFY peran ENUM('pemilik','kasir','admin_gudang') NOT NULL");
        }

        if (Schema::hasColumn('pengguna', 'pemasok_id')) {
            Schema::table('pengguna', function (Blueprint $table) {
                $table->dropIndex(['pemasok_id']);
                $table->dropColumn('pemasok_id');
            });
        }
    }
};
