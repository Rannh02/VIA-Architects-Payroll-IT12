<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\PositionController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\SssController;
use App\Http\Controllers\PhilhealthController;
use App\Http\Controllers\PagibigController;
use App\Http\Controllers\TaxController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\ReportsController;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::get('/login', function () {
    return view('auth.login');
})->name('login');

Route::get('/register', function () {
    return view('auth.register');
})->name('register');

Route::post('/register', function (Illuminate\Http\Request $request) {
    $validated = $request->validate([
        'first_name' => ['required', 'string', 'max:255'],
        'middle_name' => ['nullable', 'string', 'max:255'],
        'last_name' => ['required', 'string', 'max:255'],
        'suffix' => ['nullable', 'string', 'max:50'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    $nameParts = array_filter([
        $validated['first_name'],
        $validated['middle_name'] ?? null,
        $validated['last_name'],
        $validated['suffix'] ?? null,
    ]);
    $fullName = implode(' ', $nameParts);

    $user = \App\Models\User::create([
        'name' => $fullName,
        'email' => $validated['email'],
        'password' => \Illuminate\Support\Facades\Hash::make($validated['password']),
        'role' => 'admin',
    ]);

    // Do not auto-login after registration. Send the user to login first.
    return redirect()->route('login')->with('success', 'Registration successful! Please log in.');
})->name('register.store');

Route::get('/password-reset', function () {
    return view('auth.forgot-password');
})->name('password.request');

Route::post('/password-email', function () {
    return "Password Reset Link Sent Placeholder";
})->name('password.email');

Route::post('/login', function (Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Log::info('Login attempt for: ' . $request->email);

    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required'],
    ]);

    $remember = $request->boolean('remember');

    if (Illuminate\Support\Facades\Auth::attempt($credentials, $remember)) {
        \Illuminate\Support\Facades\Log::info('Login successful for: ' . $request->email . ' (remember=' . ($remember ? 'true' : 'false') . ')');
        $request->session()->regenerate();

        $user = Illuminate\Support\Facades\Auth::user();
        if ($user->role === 'admin') {
            return redirect()->intended(route('dashboard'));
        }

        return redirect()->intended(route('user.dashboard'));
    }

    \Illuminate\Support\Facades\Log::warning('Login failed for: ' . $request->email);
    return back()->withErrors([
        'email' => 'The provided credentials do not match our records.',
    ])->onlyInput('email');
});
Route::middleware(['auth', 'employee'])->group(function () {
    // EMPLOYEE ROUTES (Strictly for Employees only)
    Route::get('/user-dashboard', [DashboardController::class, 'userIndex'])->name('user.dashboard');
    
    Route::get('/my-attendance', [AttendanceController::class, 'myAttendance'])->name('user.attendance');
    Route::get('/my-attendance/report', [AttendanceController::class, 'report'])->name('user.attendance.report');
    
    Route::get('/payslip', [PayrollController::class, 'myPayslip'])->name('user.payslip');

    Route::get('/leave_form', [LeaveController::class, 'showForm'])->name('user.leave_form');
    Route::post('/leave_form', [LeaveController::class, 'store'])->name('user.leave_form.store');
    Route::get('/my-requests', [LeaveRequestController::class, 'myRequests'])->name('user.my_requests');
    
    Route::post('/my-attendance/clock-in', [AttendanceController::class, 'userClockIn'])->name('user.clock_in');
    Route::post('/my-attendance/clock-out', [AttendanceController::class, 'userClockOut'])->name('user.clock_out');
    Route::get('/my-attendance/day-status', [AttendanceController::class, 'getDayStatus'])->name('user.day_status');

});

// SHARED ROUTES (Accessible by both Employees and Admins)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile/settings', function () {
        if (Illuminate\Support\Facades\Auth::user()->role === 'admin') {
            return view('admin.settings.index');
        }
        return view('user.settings.index');
    })->name('profile.settings');
});

Route::middleware(['auth', 'admin'])->group(function () {
    // ADMIN ROUTES (Strictly for Admins only)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Employees Management
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::get('/employees/archived', [EmployeeController::class, 'archived'])->name('employees.archived');
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::post('/employees/{id}/restore', [EmployeeController::class, 'restore'])->name('employees.restore');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    // Departments
    Route::get('/department/index', [DepartmentController::class, 'index'])->name('department.index');
    Route::post('/department', [DepartmentController::class, 'store'])->name('department.store');
    Route::delete('/department/{department}', [DepartmentController::class, 'destroy'])->name('department.destroy');

    // Positions
    Route::get('/positions/index', [PositionController::class, 'index'])->name('position.index');
    Route::post('/positions', [PositionController::class, 'store'])->name('position.store');
    Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->name('position.destroy');

    // Deductions & Contributions
    Route::get('/sss/index', [SssController::class, 'index'])->name('sss.index');
    Route::post('/sss', [SssController::class, 'store'])->name('sss.store');
    Route::put('/sss/{sss}', [SssController::class, 'update'])->name('sss.update');
    Route::delete('/sss/{sss}', [SssController::class, 'destroy'])->name('sss.destroy');

    Route::get('/philhealth/index', [PhilhealthController::class, 'index'])->name('philhealth.index');
    Route::post('/philhealth', [PhilhealthController::class, 'store'])->name('philhealth.store');
    Route::put('/philhealth/{philhealth}', [PhilhealthController::class, 'update'])->name('philhealth.update');
    Route::delete('/philhealth/{philhealth}', [PhilhealthController::class, 'destroy'])->name('philhealth.destroy');

    Route::get('/pagibig', [PagibigController::class, 'index'])->name('pagibig.index');
    Route::post('/pagibig', [PagibigController::class, 'store'])->name('pagibig.store');
    Route::put('/pagibig/{pagibig}', [PagibigController::class, 'update'])->name('pagibig.update');
    Route::delete('/pagibig/{pagibig}', [PagibigController::class, 'destroy'])->name('pagibig.destroy');

    Route::get('/tax/index', [TaxController::class, 'index'])->name('tax.index');
    Route::post('/tax', [TaxController::class, 'store'])->name('tax.store');
    Route::put('/tax/{tax}', [TaxController::class, 'update'])->name('tax.update');
    Route::delete('/tax/{tax}', [TaxController::class, 'destroy'])->name('tax.destroy');

    // Payroll Management
    Route::post('/payroll/run/{employee}/{from}/{to}', [PayrollController::class, 'runForEmployee'])->name('payroll.run');
    Route::get('/payroll/payslip-preview', [PayrollController::class, 'payslipPreview'])->name('payroll.payslip.preview');
    Route::get('/payroll', [PayrollController::class, 'index'])->name('payroll.index');

    // Attendance Management
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('/attendance', [AttendanceController::class, 'store'])->name('attendance.store');

    // Leave Approvals & Workflow
    Route::get('/approval_workflow', [LeaveRequestController::class, 'index'])->name('approval_workflow.index');
    Route::patch('/approval_workflow/{leaveRequest}/status', [LeaveRequestController::class, 'updateStatus'])->name('approval_workflow.status');
    Route::post('/notifications/clear', [LeaveRequestController::class, 'clearNotifications'])->name('notifications.clear');
    Route::post('/notifications/mark-as-viewed', [LeaveRequestController::class, 'markAsViewed'])->name('notifications.viewed');

    // Reports
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
    Route::get('/reports/details/{type}', [ReportsController::class, 'details'])->name('reports.details');
    Route::get('/reports/export/{type}', [ReportsController::class, 'export'])->name('reports.export');
});

Route::post('/profile/photo', [App\Http\Controllers\ProfileController::class, 'updatePhoto'])->name('profile.photo.update');

Route::post('/logout', function (Illuminate\Http\Request $request) {
    Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect()->route('login');
})->name('logout');
