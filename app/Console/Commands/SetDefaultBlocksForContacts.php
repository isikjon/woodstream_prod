<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Contact;
use Illuminate\Support\Facades\Schema;

class SetDefaultBlocksForContacts extends Command
{
    protected $signature = 'contacts:set-default-blocks';
    
    protected $description = 'Set default block=1 for contacts without block value';

    public function handle()
    {
        $this->info('Setting default blocks for contacts...');
        
        $connection = 'production';
        
        if (!Schema::connection($connection)->hasColumn('contacts', 'block')) {
            $this->error('Column "block" does not exist in contacts table. Run migrations first.');
            return 1;
        }
        
        $updated = \DB::connection($connection)
            ->table('contacts')
            ->whereNull('block')
            ->orWhere('block', 0)
            ->update(['block' => 1]);
        
        $this->info("Updated {$updated} contacts with default block=1");
        $this->info('Done!');
        
        return 0;
    }
}

