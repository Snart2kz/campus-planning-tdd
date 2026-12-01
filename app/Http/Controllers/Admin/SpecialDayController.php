<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SpecialDay;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SpecialDayController extends Controller
{
    /**
     * Declare a new special day.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'date' => ['required', 'date', 'unique:special_days,date'],
        ]);

        SpecialDay::query()->create($validated);

        return to_route('admin.special-days')
            ->with('status', 'Jour spécial déclaré. Aucun cours ne peut y être programmé.');
    }
}