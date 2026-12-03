<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\branchs;
use App\Models\BranchEmployeeDiscountSetting;
use App\Models\User;
use App\Models\UserEmployeeDiscountLimit;
use Illuminate\Http\Request;

class EmployeeDiscountController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:Manage employee discounts');
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('Admin') || $user->hasRole('admin');
        $branches = $isAdmin ? branchs::orderBy('name')->get() : branchs::whereKey($user->branchs_id)->get();
        $branchId = $isAdmin ? (int) $request->input('branch_id', $user->branchs_id) : (int) $user->branchs_id;
        abort_unless($branches->contains('id', $branchId), 403);

        $branchSetting = BranchEmployeeDiscountSetting::firstWhere('branchs_id', $branchId);
        $employeeLimits = UserEmployeeDiscountLimit::where('branchs_id', $branchId)
            ->get()->keyBy('user_id');
        $employees = User::where('branchs_id', $branchId)
            ->where('active', 1)
            ->orderBy('name')
            ->get();

        return view('settings.employee-discounts', compact(
            'branches', 'branchId', 'branchSetting', 'employees', 'employeeLimits', 'isAdmin'
        ));
    }

    public function saveBranch(Request $request)
    {
        $branchId = $this->resolveBranch($request);
        $validated = $request->validate([
            'default_max_discount' => ['required', 'numeric', 'min:0', 'max:100'],
            'manager_approval_threshold' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        BranchEmployeeDiscountSetting::updateOrCreate(
            ['branchs_id' => $branchId],
            [
                'default_max_discount' => $validated['default_max_discount'],
                'manager_approval_threshold' => $validated['manager_approval_threshold'] ?? null,
            ]
        );

        return redirect()->route('settings.employee-discounts.index', ['branch_id' => $branchId])
            ->with('success', 'تم حفظ إعدادات الخصم للفرع.');
    }

    public function saveEmployee(Request $request, int $userId)
    {
        $branchId = $this->resolveBranch($request);
        $validated = $request->validate([
            'discount_limit' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $employee = User::where('id', $userId)->where('branchs_id', $branchId)->firstOrFail();
        if ($request->filled('discount_limit')) {
            UserEmployeeDiscountLimit::updateOrCreate(
                ['branchs_id' => $branchId, 'user_id' => $employee->id],
                ['discount_limit' => $validated['discount_limit']]
            );
        } else {
            UserEmployeeDiscountLimit::where('branchs_id', $branchId)
                ->where('user_id', $employee->id)->delete();
        }

        return redirect()->route('settings.employee-discounts.index', ['branch_id' => $branchId])
            ->with('success', $request->filled('discount_limit')
                ? 'تم حفظ النسبة المخصصة للموظف.'
                : 'تم إلغاء النسبة المخصصة، وسيُستخدم حد الفرع الافتراضي.');
    }

    private function resolveBranch(Request $request): int
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('Admin') || $user->hasRole('admin');
        $branchId = $isAdmin ? (int) $request->input('branch_id') : (int) $user->branchs_id;

        abort_unless(branchs::whereKey($branchId)->exists(), 404);
        return $branchId;
    }
}
