<?php

namespace App\Http\Controllers;

use App\Models\Sss;
use Illuminate\Http\Request;

class SssController extends Controller
{
    public function index()
    {
        $sss = Sss::all();

        return view('admin.Government Contribution.sss.index', compact('sss'));
    }

    public function create()
    {
        return view('admin.Government Contribution.sss.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sss_range_from'        => 'required|numeric',
            'sss_range_to'          => 'required|numeric',
            'monthly_salary_credit' => 'required|numeric',
            'employee_share'        => 'required|numeric',
            'employer_share'        => 'required|numeric',
        ]);

        // Automatically compute total contribution
        $validated['total_contribution'] =
            $validated['employee_share'] +
            $validated['employer_share'];

        Sss::create($validated);

        return redirect()->route('sss.index')
            ->with('success', 'SSS contribution added successfully.');
    }

    public function show(Sss $sss)
    {
        return view('admin.Government Contribution.sss.show', compact('sss'));
    }

    public function edit(Sss $sss)
    {
        return view('admin.Government Contribution.sss.edit', compact('sss'));
    }

    public function update(Request $request, Sss $sss)
    {
        $validated = $request->validate([
            'sss_range_from'        => 'required|numeric',
            'sss_range_to'          => 'required|numeric',
            'monthly_salary_credit' => 'required|numeric',
            'employee_share'        => 'required|numeric',
            'employer_share'        => 'required|numeric',
        ]);

        // Recompute total contribution
        $validated['total_contribution'] =
            $validated['employee_share'] +
            $validated['employer_share'];

        $sss->update($validated);

        return redirect()->route('sss.index')
            ->with('success', 'SSS contribution updated successfully.');
    }

    public function destroy(Sss $sss)
    {
        $sss->delete();

        return redirect()->route('sss.index')
            ->with('success', 'SSS contribution deleted successfully.');
    }
}