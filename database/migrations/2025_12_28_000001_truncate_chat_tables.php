<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    protected $connection = 'production';
    
    public function up(): void
    {
        DB::connection($this->connection)->statement('SET FOREIGN_KEY_CHECKS=0;');
        
        DB::connection($this->connection)->table('chat_attachments')->truncate();
        DB::connection($this->connection)->table('chat_messages')->truncate();
        DB::connection($this->connection)->table('chat_conversations')->truncate();
        
        DB::connection($this->connection)->statement('SET FOREIGN_KEY_CHECKS=1;');
    }

    public function down(): void
    {
        // No rollback for truncate
    }
};
