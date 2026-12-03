@extends('layouts.master')

@section('title', 'الخصم المسموح للموظفين')

@section('css')
<style>
    .discount-setting-card { border-radius: 12px; }
    .discount-setting-card .card-header { background: transparent; }
    .discount-setting-number { max-width: 180px; }
    @media (max-width: 767px) { .discount-setting-number { max-width: 100%; } }
</style>
@endsection

@section('page-header')
<div class="breadcrumb-header justify-content-between">
    <div class="my-auto"><h4 class="content-title mb-0">الخصم المسموح للموظفين</h4></div>
</div>
@endsection

@section('content')
<div class="row">
    <div class="col-12">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <div class="card discount-setting-card shadow-sm mb-4">
            <div class="card-header border-bottom"><h5 class="mb-0">إعدادات الفرع</h5></div>
            <div class="card-body">
                <form method="GET" action="{{ route('settings.employee-discounts.index') }}" class="form-inline mb-4">
                    <label for="branch_id" class="ml-2 font-weight-bold">الفرع</label>
                    <select id="branch_id" name="branch_id" class="form-control" onchange="this.form.submit()" @disabled(!$isAdmin)>
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branch->id === $branchId)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </form>

                <form method="POST" action="{{ route('settings.employee-discounts.branch.save') }}">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-4">
                            <label for="default_max_discount">أقصى نسبة خصم افتراضية (%)</label>
                            <input id="default_max_discount" name="default_max_discount" type="number" min="0" max="100" step="0.01" required class="form-control" value="{{ old('default_max_discount', $branchSetting->default_max_discount ?? 15) }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label for="manager_approval_threshold">يتطلب موافقة المدير إذا تجاوزت النسبة (%)</label>
                            <input id="manager_approval_threshold" name="manager_approval_threshold" type="number" min="0" max="100" step="0.01" class="form-control" value="{{ old('manager_approval_threshold', $branchSetting->manager_approval_threshold ?? '') }}" placeholder="اتركه فارغًا لإلغاء الموافقة">
                        </div>
                        <div class="form-group col-md-4">
                            <button class="btn btn-primary" type="submit">حفظ النسبة الافتراضية</button>
                        </div>
                    </div>
                    <small class="text-muted">عند تجاوز عتبة المدير، يلزم اعتماد مدير مخوّل من الفرع نفسه قبل حفظ الفاتورة أو التسعيرة.</small>
                </form>
            </div>
        </div>

        <div class="card discount-setting-card shadow-sm">
            <div class="card-header border-bottom"><h5 class="mb-0">نسب مخصصة لكل موظف</h5></div>
            <div class="card-body table-responsive">
                <table class="table table-striped table-bordered text-center">
                    <thead><tr><th>الموظف</th><th>النسبة الحالية</th><th>مصدر النسبة</th><th>نسبة مخصصة (%)</th><th>الإجراء</th></tr></thead>
                    <tbody>
                    @forelse ($employees as $employee)
                        @php
                            $override = $employeeLimits->get($employee->id);
                            $effectiveLimit = $override?->discount_limit ?? ($branchSetting->default_max_discount ?? 15);
                        @endphp
                        <tr>
                            <td class="align-middle">{{ $employee->name }}</td>
                            <td class="align-middle">{{ number_format($effectiveLimit, 2) }}%</td>
                            <td class="align-middle"><span class="badge badge-{{ $override ? 'info' : 'secondary' }}">{{ $override ? 'مخصصة' : 'افتراضية' }}</span></td>
                            <td>
                                <form id="employee-discount-{{ $employee->id }}" method="POST" action="{{ route('settings.employee-discounts.employee.save', $employee->id) }}">
                                    @csrf
                                    <input type="hidden" name="branch_id" value="{{ $branchId }}">
                                    <input class="form-control mx-auto discount-setting-number" type="number" min="0" max="100" step="0.01" name="discount_limit" value="{{ $override?->discount_limit }}" placeholder="فارغ = الافتراضية">
                                </form>
                            </td>
                            <td class="align-middle"><button class="btn btn-sm btn-success" type="submit" form="employee-discount-{{ $employee->id }}">حفظ</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">لا يوجد موظفون نشطون في هذا الفرع.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                <small class="text-muted">اترك الحقل فارغًا ثم اضغط حفظ لإزالة النسبة المخصصة والعودة إلى نسبة الفرع.</small>
            </div>
        </div>
    </div>
</div>
@endsection
