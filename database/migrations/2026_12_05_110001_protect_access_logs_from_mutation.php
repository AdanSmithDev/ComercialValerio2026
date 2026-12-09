<?php

use Database\Migrations\AppendOnly;
use Illuminate\Database\Migrations\Migration;

require_once __DIR__.'/support/AppendOnly.php';

return new class extends Migration
{
    /** RF-004 / BR-005 and BR-050. */
    public function up(): void
    {
        AppendOnly::add('access_logs');
    }

    public function down(): void
    {
        AppendOnly::drop('access_logs');
    }
};
