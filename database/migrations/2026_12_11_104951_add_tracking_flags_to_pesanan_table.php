<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('pesanan')) {
            return;
        }

        if (! Schema::hasColumn('pesanan', 'stok_terpotong')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $table->boolean('stok_terpotong')->default(false)->after('status_pesanan');
            });
        }

        if (! Schema::hasColumn('pesanan', 'poin_teralokasi')) {
            Schema::table('pesanan', function (Blueprint $table) {
                $table->boolean('poin_teralokasi')->default(false)->after('stok_terpotong');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('pesanan')) {
            return;
        }

        $columnsToDrop = [];

        if (Schema::hasColumn('pesanan', 'stok_terpotong')) {
            $columnsToDrop[] = 'stok_terpotong';
        }

        if (Schema::hasColumn('pesanan', 'poin_teralokasi')) {
            $columnsToDrop[] = 'poin_teralokasi';
        }

        if (! empty($columnsToDrop)) {
            Schema::table('pesanan', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};
