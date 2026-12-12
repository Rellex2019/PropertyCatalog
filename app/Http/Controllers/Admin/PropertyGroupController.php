<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyGroup;
use Illuminate\Http\Request;

class PropertyGroupController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:property_groups,name',
        ]);

        $group = PropertyGroup::create($validated);

        if ($request->wantsJson()) {
            return response()->json(['group' => $group]);
        }

        return back()->with('success', 'Группа создана.');
    }

    public function destroy(PropertyGroup $group)
    {
        $group->delete();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Группа удалена.');
    }
}
