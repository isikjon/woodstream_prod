@php
$contactsByBlock = cache()->remember('active_contacts_by_block', 3600, function () {
    try {
        $contacts = \App\Models\Contact::query()
            ->select(['name', 'telegram', 'block', 'order'])
            ->active()
            ->orderBy('block')
            ->orderBy('order')
            ->get();
    } catch (\Throwable $e) {
        \Log::warning('contacts-list: ' . $e->getMessage());
        return [];
    }
    
    $grouped = [];
    foreach ($contacts as $contact) {
        $telegramNick = $contact->telegram;
        if ($telegramNick && !str_starts_with($telegramNick, '@')) {
            if (preg_match('/@([a-zA-Z0-9_]+)/', $telegramNick, $matches)) {
                $telegramNick = '@' . $matches[1];
            } elseif (!str_starts_with($telegramNick, 'http')) {
                $telegramNick = '@' . $telegramNick;
            }
        }
        
        $block = $contact->block ?? 1;
        if (!isset($grouped[$block])) {
            $grouped[$block] = [];
        }
        
        $grouped[$block][] = [
            'name' => $contact->name,
            'telegram' => $telegramNick,
            'telegram_url' => $contact->telegram && str_starts_with($contact->telegram, 'http') 
                ? $contact->telegram 
                : ($telegramNick ? 'https://t.me/' . ltrim($telegramNick, '@') : null)
        ];
    }
    
    return $grouped;
});
@endphp

<div class="contacts-blocks">
    @foreach([1, 2, 3] as $blockNum)
        @if(isset($contactsByBlock[$blockNum]) && count($contactsByBlock[$blockNum]) > 0)
            <div class="contacts-block">
                <ul>
                    @foreach($contactsByBlock[$blockNum] as $contact)
                        <li>
                            @if($contact['telegram'])
                                <a href="{{ $contact['telegram_url'] }}" target="_blank" style="color: #0088cc; text-decoration: none; font-weight: 600;">{{ $contact['telegram'] }}</a>
                                <span style="font-weight: 500;">{{ $contact['name'] }}</span>
                            @else
                                <strong>{{ $contact['name'] }}</strong>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endforeach
</div>

<style>
.contacts-blocks {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 30px;
    margin: 30px 0;
}

.contacts-block ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.contacts-block li {
    margin-bottom: 20px;
    padding-bottom: 20px;
    border-bottom: 1px solid #eee;
}

.contacts-block li:last-child {
    border-bottom: none;
    margin-bottom: 0;
    padding-bottom: 0;
}

@media (max-width: 768px) {
    .contacts-blocks {
        grid-template-columns: 1fr;
        gap: 20px;
    }
}
</style>


