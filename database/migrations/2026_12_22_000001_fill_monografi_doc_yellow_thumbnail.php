<?php

use App\Models\Document;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Document::syncMonografiThumbnails2026();
    }

    public function down(): void
    {
        // Thumbnail dibiarkan aman agar tidak menghapus thumbnail yang diunggah manual
    }
};
