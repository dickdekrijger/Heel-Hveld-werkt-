<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function index(): View
    {
        return view('admin.messages', [
            'messages' => ContactMessage::query()->orderByRaw('handled_at is not null')->latest()->paginate(30),
        ]);
    }

    public function update(ContactMessage $contactMessage): RedirectResponse
    {
        $contactMessage->update(['handled_at' => $contactMessage->handled_at ? null : now()]);

        return back()->with('status', $contactMessage->handled_at ? 'Gemarkeerd als afgehandeld.' : 'Weer open gezet.');
    }
}
