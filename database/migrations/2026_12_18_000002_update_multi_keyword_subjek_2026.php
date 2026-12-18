<?php

use App\Models\Document;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Document::syncMultiKeywordSubjek2026();
    }

    public function down(): void
    {
        // Tidak mengembalikan subjek lama secara paksa agar edit manual admin tetap aman
    }
};
