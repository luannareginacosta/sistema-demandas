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
       Schema::table('convenio_financeiros', function (Blueprint $t) {
        $t->string('comprovante_pdf')->nullable()->after('documento');
    });
}

public function down(): void
{
    Schema::table('convenio_financeiros', function (Blueprint $t) {
        $t->dropColumn('comprovante_pdf');
    });
}
};
