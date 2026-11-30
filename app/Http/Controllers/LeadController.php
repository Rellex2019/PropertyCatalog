<?php

namespace App\Http\Controllers;

use App\Http\Requests\LeadRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;

class LeadController extends Controller
{
    public function store(LeadRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        Contact::create([
            'kind' => Contact::KIND_LEAD,
            'user_id' => $request->user()?->id,
            'name' => $validated['name'],
            'email' => $validated['email'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'message' => $validated['message'] ?? null,
            'source' => 'home',
            'status' => Contact::STATUS_NEW,
            'consent' => true,
            'consent_at' => now(),
            'privacy_version' => config('legal.privacy_version'),
        ]);

        return back();
    }
}
