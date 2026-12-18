<?php

use App\Models\DocumentRelation;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        DocumentRelation::syncAllPuuRelations2026();
    }

    public function down(): void
    {
        // Tidak menghapus relasi secara paksa agar data yang sudah diedit admin tetap aman
    }
};
