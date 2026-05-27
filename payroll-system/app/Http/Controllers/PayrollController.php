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

        /*attendance*/
        $attendances = Attendance::where('employee_id', $employee->employee_id)
            ->whereBetween('date', [$from, $to])
            ->get();

        $daysWorked = $attendances->filter(function ($att) {
            return strtolower(trim($att->status)) === 'present';
        })->count();

        $absentDays = $attendances->filter(function ($att) {
            return strtolower(trim($att->status)) === 'absent';
        })->count();

        $lateMinutes = $attendances->sum('late_minutes');
        $undertimeMinutes = $attendances->sum('undertime_minutes');

        /*salary computation*/
        $dailyRate = $employee->daily_rate;
        $totalDays = $daysWorked + $absentDays;
        $basicSalary = $dailyRate * $totalDays;

        $hourlyRate = $dailyRate / 8;
        $minuteRate = $hourlyRate / 60;

        $absenceDeduction = $dailyRate * $absentDays;
        $lateDeduction = $minuteRate * $lateMinutes;
        $undertimeDeduction = $minuteRate * $undertimeMinutes;

        /*government contributions*/
        $monthlySalary = $employee->salary_rate ?? ($employee->position->basic_salary ?? 0);
        $breakdown = $payrollService->compute($employee, $monthlySalary);

        $sss = $breakdown['sss']['employee_share'] ?? 0;
        $philhealth = $breakdown['philhealth']['employee_share'] ?? 0;
        $pagibig = $breakdown['pagibig']['employee_share'] ?? 0;

        /*total deductions*/
        $totalDeductions =
            $absenceDeduction +
            $lateDeduction +
            $undertimeDeduction +
            $sss +
            $philhealth +
            $pagibig;

        /*net pay*/
        $grossPay = $basicSalary;
        $netPay = $grossPay - $totalDeductions;

        /*save payroll record*/
        $payroll = Payroll::create([
            'employee_id' => $employee->employee_id,

            'payroll_period_start' => $from,
            'payroll_period_end' => $to,
            'payroll_date' => now(),

            'basic_salary' => $basicSalary,
            'overtime_pay' => 0,
            'gross_pay' => $grossPay,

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