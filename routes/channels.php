<?php

use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('chat.conversation.{conversationId}', function ($user, $conversationId) {
    return true;
});

Broadcast::channel('chat.managers', function ($user) {
    return $user !== null;
});
