<?php

namespace Database\Seeders;

use App\Models\Contact;
use Illuminate\Database\Seeder;

class ContactsSeeder extends Seeder
{
    public function run(): void
    {
        $contacts = [
            [
                'name' => 'Елена',
                'telegram' => '@Elena1001antik',
                'block' => 1,
                'visability' => 1,
                'order' => 10,
                'avatar' => '',
                'phone' => '',
                'instagram' => '',
            ],
            [
                'name' => 'Сергей',
                'telegram' => '@bogdanov_sergeym',
                'block' => 2,
                'visability' => 1,
                'order' => 20,
                'avatar' => '',
                'phone' => '',
                'instagram' => '',
            ],
            [
                'name' => 'Наталья',
                'telegram' => '@NataliaAntik',
                'block' => 2,
                'visability' => 1,
                'order' => 21,
                'avatar' => '',
                'phone' => '',
                'instagram' => '',
            ],
            [
                'name' => 'Сергей',
                'telegram' => '@sg_wagners',
                'block' => 3,
                'visability' => 1,
                'order' => 30,
                'avatar' => '',
                'phone' => '',
                'instagram' => '',
            ],
        ];

        foreach ($contacts as $contact) {
            Contact::updateOrCreate(
                ['telegram' => $contact['telegram']],
                $contact
            );
        }
    }
}
