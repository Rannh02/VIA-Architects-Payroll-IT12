<?php

namespace App\Http\Controllers;

use App\Models\Pagibig;
use Illuminate\Http\Request;

class PagibigController extends Controller
{
    /**
     * Display Pag-IBIG configuration
     */
    public function index()
    {
        $config = Pagibig::first();

        return view('admin.Government Contribution.pagibig.index', compact('config'));
    }

    /**
     * Create OR Update Pag-IBIG config
     */
    public function update(Request $request)
    {
        $request->validate([
            'employee_rate' => 'required|numeric',
            'employer_rate' => 'required|numeric',
            'maximum_contribution' => 'required|numeric',
        ]);

        $config = Pagibig::first();

        if (!$config) {
            Pagibig::create($request->all());
        } else {
            $config->update($request->all());
        }

        return redirect()->route('pagibig.index')
            ->with('success', 'Pag-ibig updated successfully.');
    }
}