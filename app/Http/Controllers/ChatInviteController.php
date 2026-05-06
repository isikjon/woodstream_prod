<?php

namespace App\Http\Controllers;

use App\Models\ChatInviteLink;
use Illuminate\Http\Request;

class ChatInviteController extends Controller
{
    public function show(string $token)
    {
        $link = ChatInviteLink::where('token', $token)->first();

        if (!$link || !$link->isUsable()) {
            abort(404);
        }

        return view('chat.invite', [
            'inviteLink' => $link,
            'inviteToken' => $token,
        ]);
    }
}
