<?php

namespace App\Services;

use App\Models\PagIbigConfig;

class PagIbigService
{
    public function compute($salary)
    {
        $config = PagIbigConfig::first();

        if (!$config) {
            return [
                'employee_share' => 0,
                'employer_share' => 0,
                'total' => 0,
            ];
        }

        $employee = $salary * ($config->employee_rate / 100);
        $employer = $salary * ($config->employer_rate / 100);

        // Apply cap
        $employee = min($employee, $config->maximum_contribution);
        $employer = min($employer, $config->maximum_contribution);

        return [
            'employee_share' => $employee,
            'employer_share' => $employer,
            'total' => $employee + $employer,
        ];
    }
}