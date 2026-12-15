<?php

use Illuminate\Database\Migrations\Migration;

// Historical marker for installations that briefly used the procurement preview.
// The following migration preserves its tables before the full procurement schema is applied.
return new class extends Migration
{
    public function up(): void {}

    public function down(): void {}
};
