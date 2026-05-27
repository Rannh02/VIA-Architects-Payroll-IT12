<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Employee;
use App\Models\Attendance;
use App\Models\Payroll;
use App\Models\Payroll_Deduction as PayrollDeduction;
use App\Services\PayrollService;

class PayrollController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to   = $request->input('to', now()->endOfMonth()->toDateString());

        $employees = Employee::with(['department', 'position'])->get();

        $payrolls = Payroll::with(['employee', 'deductions'])
            ->where(function($query) use ($from, $to) {
                $query->whereBetween('payroll_period_start', [$from, $to])
                      ->orWhereBetween('payroll_period_end', [$from, $to]);
            })
            ->latest()
            ->get();

        $payrolls = Payroll::with('employee')->latest()->get();

        return view('admin.employees.payroll_run', compact('employees', 'payrolls'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'from' => 'required|date',
            'to' => 'required|date',
        ]);

        $from = $request->from;
        $to = $request->to;

        $employees = Employee::where('status', 'active')->get();

        return view('admin.payroll.summary', compact(
            'employees',
            'from',
            'to'
        ));
    }

    public function runForEmployee(
        Employee $employee,
        $from,
        $to,
        PayrollService $payrollService
    ) {

        /*attendance*/
        $attendances = Attendance::where('employee_id', $employee->employee_id)
    public function runForEmployee(Employee $employee, $from, $to)
    {
        // Fetch Attendances
        $attendances = Attendance::where('employee_id', $employee->id)
            ->whereBetween('date', [$from, $to])
            ->get();

        $daysWorked = $attendances->filter(function ($att) {
            return strtolower(trim($att->status)) === 'present';
        })->count();

        $absentDays = $attendances->filter(function ($att) {
            return strtolower(trim($att->status)) === 'absent';
        })->count();
        // Calculate Working Days & Absences
        $daysWorked = $attendances
            ->where('status', 'Present')
            ->count();

        $absentDays = $attendances
            ->where('status', 'Absent')
            ->count();

        $lateMinutes = $attendances->sum('late_minutes');
        $undertimeMinutes = $attendances->sum('undertime_minutes');
        $totalLateMinutes = $attendances->sum('late_minutes');

        $totalUndertimeMinutes = $attendances->sum('undertime_minutes');

        /*salary computation*/
        // Salary Rates
        $dailyRate = $employee->daily_rate;
        $totalDays = $daysWorked + $absentDays;
        $basicSalary = $dailyRate * $totalDays;

        $hourlyRate = $dailyRate / 8;
        $minuteRate = $hourlyRate / 60;

        // Earnings
        $basicSalary = $dailyRate * $daysWorked;

        // Deductions
        $absenceDeduction = $dailyRate * $absentDays;
        $lateDeduction = $minuteRate * $lateMinutes;
        $undertimeDeduction = $minuteRate * $undertimeMinutes;

        $lateDeduction = $minuteRate * $totalLateMinutes;

        $undertimeDeduction = $minuteRate * $totalUndertimeMinutes;

        /*government contributions*/
        $monthlySalary = $employee->salary_rate ?? ($employee->position->basic_salary ?? 0);
        $breakdown = $payrollService->compute($employee, $monthlySalary);

        $sss = $breakdown['sss']['employee_share'] ?? 0;
        $philhealth = $breakdown['philhealth']['employee_share'] ?? 0;
        $pagibig = $breakdown['pagibig']['employee_share'] ?? 0;

        /*total deductions*/
        // Government Contributions
        $sss = 300;
        $philhealth = 200;
        $hdmf = 100;
        $tax = 500;

        $totalDeductions =
            $absenceDeduction +
            $lateDeduction +
            $undertimeDeduction +
            $sss +
            $philhealth +
            $hdmf +
            $tax;

        /*net pay*/
        $grossPay = $basicSalary;
        $netPay = $grossPay - $totalDeductions;
        $grossSalary = $basicSalary;

        $netPay = $grossSalary - $totalDeductions;

        /*save payroll record*/
        // Save Payroll
        $payroll = Payroll::create([
            'employee_id' => $employee->employee_id,

            'payroll_period_start' => $from,
            'payroll_period_end' => $to,
            'payroll_date' => now(),

            'basic_salary' => $basicSalary,
            'overtime_pay' => 0,
            'gross_pay' => $grossPay,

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
        ]);

        /*save deductions*/
        \App\Models\Deduction::firstOrCreate(['deduction_id' => 1], ['deduction_name' => 'SSS']);
        \App\Models\Deduction::firstOrCreate(['deduction_id' => 2], ['deduction_name' => 'PhilHealth']);
        \App\Models\Deduction::firstOrCreate(['deduction_id' => 3], ['deduction_name' => 'Pag-IBIG']);
        \App\Models\Deduction::firstOrCreate(['deduction_id' => 4], ['deduction_name' => 'Tax']);

        PayrollDeduction::create([
            'payroll_id' => $payroll->payroll_id,
            'deduction_id' => 1,
            'deduction_amount' => $sss,
        ]);

        PayrollDeduction::create([
            'payroll_id' => $payroll->payroll_id,
            'deduction_id' => 2,
            'deduction_amount' => $philhealth,
        ]);

        PayrollDeduction::create([
            'payroll_id' => $payroll->payroll_id,
            'deduction_id' => 3,
            'deduction_amount' => $pagibig,
        ]);

        /*return payslip view*/
        return view('user.payslip.payslip', [
            'employee' => $employee,
            'payroll' => $payroll,
            'breakdown' => $breakdown,
        ]);
            'sss' => $sss,
            'philhealth' => $philhealth,
            'hdmf' => $hdmf,
            'tax' => $tax,
        ]);

        return view('admin.payroll.payslip', compact(
            'employee',
            'payroll'
        ));
    }

    // ─────────────────────────────────────────────
    //  USER: View own payslip
    // ─────────────────────────────────────────────
    public function myPayslip(Request $request, PayrollService $payrollService)
    {
        $employee = Auth::user()->employee;

        if (!$employee) {
            return view('user.payslip.payslip', [
                'error' => 'No employee record found for your account. Please contact admin.',
                'employee' => null,
                'payroll' => null,
                'breakdown' => null,
            ]);
        }

        // Get specific or latest payroll
        $payrollId = $request->query('payroll_id');
        if ($payrollId) {
            $payroll = Payroll::where('employee_id', $employee->employee_id)
                ->where('payroll_id', $payrollId)
                ->first();
        } else {
            $payroll = Payroll::where('employee_id', $employee->employee_id)
                ->latest('payroll_period_end')
                ->first();
        }

        if (!$payroll) {
            return view('user.payslip.payslip', [
                'error' => 'No payslip found for your account. Please wait for the admin to process your payroll.',
                'employee' => $employee,
                'payroll' => null,
                'breakdown' => null,
            ]);
        }

        // Compute the breakdown based on the monthly salary of the employee
        $monthlySalary = $employee->salary_rate ?? ($employee->position->basic_salary ?? 0);
        $breakdown = $payrollService->compute($employee, $monthlySalary);

        return view('user.payslip.payslip', compact('employee', 'payroll', 'breakdown'));
    }

    // ─────────────────────────────────────────────
    //  ADMIN: Preview a payslip
    // ─────────────────────────────────────────────
    public function payslipPreview(Request $request, PayrollService $payrollService)
    {
        $payrollId = $request->query('payroll_id');
        $payroll = Payroll::with('employee')->findOrFail($payrollId);
        $employee = $payroll->employee;

        // Compute the breakdown based on the monthly salary of the employee
        $monthlySalary = $employee->salary_rate ?? ($employee->position->basic_salary ?? 0);
        $breakdown = $payrollService->compute($employee, $monthlySalary);

        return view('user.payslip.payslip', compact('employee', 'payroll', 'breakdown'));
    }
}
