<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Contact;
use Illuminate\Support\Facades\Schema;

class DisableAllContacts extends Command
{
    protected $signature = 'contacts:disable-all';
    
    protected $description = 'Disable all contacts from display';

    public function handle()
    {
        $this->info('Disabling all contacts...');
        
        $connection = 'production';
        $hasVisability = Schema::connection($connection)->hasColumn('contacts', 'visability');
        $hasIsActive = Schema::connection($connection)->hasColumn('contacts', 'is_active');
        
        $updated = 0;
        
        if ($hasVisability) {
            $count = \DB::connection($connection)
                ->table('contacts')
                ->where('visability', 1)
                ->orWhereNull('visability')
                ->update(['visability' => 0]);
            $updated += $count;
            $this->info("Updated visability field: {$count} contacts");
        }
        
        if ($hasIsActive) {
            $count = \DB::connection($connection)
                ->table('contacts')
                ->where('is_active', 1)
                ->orWhereNull('is_active')
                ->update(['is_active' => 0]);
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
        $this->info('Done! All contacts are now disabled.');
        
        return 0;
    }
}

