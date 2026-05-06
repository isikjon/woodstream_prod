<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Contact;
use Illuminate\Support\Facades\Schema;

class EnableAllContacts extends Command
{
    protected $signature = 'contacts:enable-all';
    
    protected $description = 'Enable all contacts for display';

    public function handle()
    {
        $this->info('Enabling all contacts...');
        
        $connection = 'production';
        $hasVisability = Schema::connection($connection)->hasColumn('contacts', 'visability');
        $hasIsActive = Schema::connection($connection)->hasColumn('contacts', 'is_active');
        
        $updated = 0;
        
        if ($hasVisability) {
            $count = \DB::connection($connection)
                ->table('contacts')
                ->where('visability', 0)
                ->orWhereNull('visability')
                ->update(['visability' => 1]);
            $updated += $count;
            $this->info("Updated visability field: {$count} contacts");
        }
        
        if ($hasIsActive) {
            $count = \DB::connection($connection)
                ->table('contacts')
                ->where('is_active', 0)
                ->orWhereNull('is_active')
                ->update(['is_active' => 1]);
            $updated += $count;
            $this->info("Updated is_active field: {$count} contacts");
        }
        
        if (!$hasVisability && !$hasIsActive) {
            $this->error('No visibility fields found in contacts table');
            return 1;
        }
        
        $total = Contact::count();
        $this->info("Total contacts: {$total}");
        $this->info("Total updated: {$updated}");
        $this->info('Done!');
        
        return 0;
    }
}

