<?php

namespace App\Services;

class PhilHealthService
{
    public function compute($salary)
    {
        // Apply floor and ceiling
        $salary = max(10000, min($salary, 100000));

        $total = $salary * 0.05;

        return [
            'employee_share' => $total / 2,
            'employer_share' => $total / 2,
            'total' => $total,
        ];
    }
}