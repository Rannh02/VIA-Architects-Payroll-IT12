<?php

namespace App\Services;

use App\Models\Sss;

class SSSService
{
    public function compute($salary)
    {
        $bracket = Sss::where('sss_range_from', '<=', $salary)
            ->where('sss_range_to', '>=', $salary)
            ->first();

        if (!$bracket) {
            return [
                'employee_share' => 0,
                'employer_share' => 0,
                'total' => 0,
            ];
        }

        return [
            'employee_share' => $bracket->employee_share,
            'employer_share' => $bracket->employer_share,
            'total' => $bracket->employee_share + $bracket->employer_share,
        ];
    }
}