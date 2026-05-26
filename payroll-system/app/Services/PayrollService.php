<?php

namespace App\Services;

use App\Models\Sss;
use App\Models\Philhealth;
use App\Models\Pagibig;

class PayrollService
{
    public function compute($employee, $salary)
    {
        return [
            'sss' => $this->computeSSS($salary),
            'philhealth' => $this->computePhilHealth($salary),
            'pagibig' => $this->computePagIbig($salary),
        ];
    }

    /* =========================
        SSS (BRACKET SYSTEM)
    ========================= */
    private function computeSSS($salary)
    {
        $row = Sss::where('sss_range_from', '<=', $salary)
            ->where('sss_range_to', '>=', $salary)
            ->first();

        if (!$row) {
            return [
                'employee_share' => 0,
                'employer_share' => 0,
                'total' => 0,
            ];
        }

        return [
            'employee_share' => $row->employee_share,
            'employer_share' => $row->employer_share,
            'total' => $row->employee_share + $row->employer_share,
        ];
    }

    /* =========================
        PHILHEALTH (FIXED %)
    ========================= */
    private function computePhilHealth($salary)
    {
        $rate = 0.05; // 5%

        $total = $salary * $rate;

        return [
            'employee_share' => $total / 2,
            'employer_share' => $total / 2,
            'total' => $total,
        ];
    }

    /* =========================
        PAG-IBIG (CONFIG SYSTEM)
    ========================= */
    private function computePagIbig($salary)
    {
        $config = Pagibig::first();

        if (!$config) {
            return [
                'employee_share' => 0,
                'employer_share' => 0,
                'total' => 0,
            ];
        }

        $employee = $salary * ($config->employee_rate / 100);
        $employer = $salary * ($config->employer_rate / 100);

        $employee = min($employee, $config->maximum_contribution);
        $employer = min($employer, $config->maximum_contribution);

        return [
            'employee_share' => $employee,
            'employer_share' => $employer,
            'total' => $employee + $employer,
        ];
    }
}