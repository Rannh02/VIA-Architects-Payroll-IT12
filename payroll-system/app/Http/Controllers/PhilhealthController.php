<?php

namespace App\Http\Controllers;

use App\Models\Philhealth;
use Illuminate\Http\Request;

class PhilhealthController extends Controller
{
    public function index()
    {
        $philhealth = Philhealth::all();
        return view('admin.Government Contribution.philhealth.index', compact('philhealth'));
    }

    public function create()
    {
        return view('admin.Government Contribution.philhealth.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'salary_from' => 'required|numeric',
            'salary_to'   => 'required|numeric',
        ]);

        $data = $this->computePhilhealth($validated['salary_from']);

        Philhealth::create(array_merge($validated, $data));

        return redirect()->route('philhealth.index')
            ->with('success', 'PhilHealth record added successfully.');
    }

    public function show(Philhealth $philhealth)
    {
        return view('admin.Government Contribution.philhealth.show', compact('philhealth'));
    }

    public function edit(Philhealth $philhealth)
    {
        return view('admin.Government Contribution.philhealth.edit', compact('philhealth'));
    }

    public function update(Request $request, Philhealth $philhealth)
    {
        $validated = $request->validate([
            'salary_from' => 'required|numeric',
            'salary_to'   => 'required|numeric',
        ]);

        $data = $this->computePhilhealth($validated['salary_from']);

        $philhealth->update(array_merge($validated, $data));

        return redirect()->route('philhealth.index')
            ->with('success', 'PhilHealth updated successfully.');
    }

    public function destroy(Philhealth $philhealth)
    {
        $philhealth->delete();

        return redirect()->route('philhealth.index')
            ->with('success', 'PhilHealth record deleted successfully.');
    }

    /**
     * CORE PHILHEALTH COMPUTATION
     */
    private function computePhilhealth($salary)
    {
        // Apply salary limits
        $salary = max(10000, min($salary, 100000));

        // 5% contribution
        $total = $salary * 0.05;

        return [
            'total_contribution' => $total,
            'employee_share' => $total / 2,
            'employer_share' => $total / 2,
        ];
    }
}