<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Services\PayrollService;

class PayrollController extends Controller
{
    public function index()
    {
        $employees = Employee::with(['department', 'position'])->get();
        $payrolls = Payroll::with('employee')->latest()->get();

        return view('admin.employees.payroll_run', compact('employees', 'payrolls'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'from' => 'required|date',
            'to'   => 'required|date',
        ]);

        $employees = Employee::where('status', 'active')->get();

        return view('admin.payroll.summary', [
            'employees' => $employees,
            'from' => $request->from,
            'to' => $request->to,
        ]);
    }

    public function runForEmployee(
        Employee $employee,
        $from,
        $to,
        PayrollService $payrollService
    ) {
        /*
        |----------------------------------
        | 1. ATTENDANCE
        |----------------------------------
        */
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$from, $to])
            ->get();

        $daysWorked = $attendances->where('status', 'Present')->count();
        $absentDays = $attendances->where('status', 'Absent')->count();

        $totalLateMinutes = $attendances->sum('late_minutes');
        $totalUndertimeMinutes = $attendances->sum('undertime_minutes');

        /*
        |----------------------------------
        | 2. SALARY COMPUTATION
        |----------------------------------
        */
        $dailyRate = $employee->daily_rate;

        $basicSalary = $dailyRate * $daysWorked;

        $hourlyRate = $dailyRate / 8;
        $minuteRate = $hourlyRate / 60;

        $absenceDeduction = $dailyRate * $absentDays;
        $lateDeduction = $minuteRate * $totalLateMinutes;
        $undertimeDeduction = $minuteRate * $totalUndertimeMinutes;

        /*
        |----------------------------------
        | 3. GOVERNMENT CONTRIBUTIONS
        |----------------------------------
        */
        $breakdown = $payrollService->compute($employee, $basicSalary);

        $sss = $breakdown['sss']['employee_share'] ?? 0;
        $philhealth = $breakdown['philhealth']['employee_share'] ?? 0;
        $pagibig = $breakdown['pagibig']['employee_share'] ?? 0;

        /*
        |----------------------------------
        | 4. TOTAL DEDUCTIONS
        |----------------------------------
        */
        $totalDeductions =
            $absenceDeduction +
            $lateDeduction +
            $undertimeDeduction +
            $sss +
            $philhealth +
            $pagibig;

        /*
        |----------------------------------
        | 5. NET PAY
        |----------------------------------
        */
        $grossSalary = $basicSalary;
        $netPay = $grossSalary - $totalDeductions;

        /*
        |----------------------------------
        | 6. SAVE PAYROLL
        |----------------------------------
        */
        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'from_date' => $from,
            'to_date' => $to,

            'days_worked' => $daysWorked,
            'absent_days' => $absentDays,
            'late_minutes' => $totalLateMinutes,
            'undertime_minutes' => $totalUndertimeMinutes,

            'gross_salary' => $grossSalary,
            'total_deductions' => $totalDeductions,
            'net_pay' => $netPay,

            'sss' => $sss,
            'philhealth' => $philhealth,
            'hdmf' => $pagibig,
        ]);

        /*
        |----------------------------------
        | 7. RETURN PAYSLIP
        |----------------------------------
        */
        return view('admin.payroll.payslip', [
            'employee' => $employee,
            'payroll' => $payroll,
            'breakdown' => $breakdown,
        ]);
    }
}