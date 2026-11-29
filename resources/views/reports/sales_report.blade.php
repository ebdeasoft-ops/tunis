@extends('layouts.master')

@section('css')
    <!-- Internal Data table css -->
    <link href="{{ URL::asset('assets/plugins/datatable/css/dataTables.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/datatable/css/buttons.bootstrap4.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/datatable/css/responsive.bootstrap4.min.css') }}" rel="stylesheet" />
    <link href="{{ URL::asset('assets/plugins/select2/css/select2.min.css') }}" rel="stylesheet">
    <link href="{{ URL::asset('assets/plugins/spectrum-colorpicker/spectrum.css') }}" rel="stylesheet">
@endsection

@section('title')
    {{ __('home.Historyـofـproductـsales') }}
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h4 class="content-title mb-0 my-auto">{{ __('home.Historyـofـproductـsales') }}</h4>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection

@section('content')

    <!-- عرض الأخطاء -->
    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <button aria-label="Close" class="close" data-dismiss="alert" type="button">
                <span aria-hidden="true">&times;</span>
            </button>
            <strong>خطأ!</strong>
            <ul class="mb-0 mt-2">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- row -->
    <div class="row">
        <div class="col-xl-12">
            <div class="card shadow-sm mg-b-20" style="border-radius: 12px; border: none;">

                <!-- نموذج البحث -->
                <div class="card-header bg-transparent pb-3 pt-4 border-bottom-0">
                    <form action="{{ url(Mcamara\LaravelLocalization\Facades\LaravelLocalization::getCurrentLocale() . '/salesReport') }}"
                          method="POST" role="search" autocomplete="off">
                        {{ csrf_field() }}

                        <div class="row align-items-end">
                            <!-- من تاريخ -->
                            <div class="col-lg-2 mg-t-10">
                                <label class="form-label font-weight-bold text-muted">{{ __('report.fromdate') }}</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text bg-light">
                                            <i class="fas fa-calendar-alt text-primary"></i>
                                        </div>
                                    </div>
                                    <input class="form-control fc-datepicker" value="{{ $start_at ?? '' }}"
                                           name="start_at" placeholder="YYYY-MM-DD" type="text" required>
                                </div>
                            </div>

                            <!-- إلى تاريخ -->
                            <div class="col-lg-2 mg-t-10">
                                <label class="form-label font-weight-bold text-muted">{{ __('report.todate') }}</label>
                                <div class="input-group">
                                    <div class="input-group-prepend">
                                        <div class="input-group-text bg-light">
                                            <i class="fas fa-calendar-alt text-primary"></i>
                                        </div>
                                    </div>
                                    <input class="form-control fc-datepicker" name="end_at"
                                           value="{{ $end_at ?? '' }}" placeholder="YYYY-MM-DD" type="text" required>
                                </div>
                            </div>

                            <!-- البحث باسم العميل -->
                            <div class="col-lg-3 mg-t-10">
                                <label class="form-label font-weight-bold text-muted">{{ __('home.searchbyclientname') }}</label>
                                <select class="form-control select2" name="UserId" required>
                                    <option value="-">{{ __('home.searchbyclientname') }}</option>
                                    @foreach (App\Models\customers::select('id', 'name')->get() as $customer)
                                        <option value="{{ $customer->id }}" {{ (isset($customer_id) && $customer_id == $customer->id) ? 'selected' : '' }}>
                                            {{ $customer->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- الفرع -->
                            <div class="col-lg-2 mg-t-10">
                                <label class="form-label font-weight-bold text-muted">{{ __('users.branch') }}</label>
                                <select class="form-control" name="branch" required>
                                    <option value="{{ Auth()->user()->branch->id }}">{{ Auth()->user()->branch->name }}</option>
                                    @can('System setting')
                                        <option value="-">{{ __('users.allbranchs') }}</option>
                                        @foreach (App\Models\branchs::select('id', 'name')->get() as $branch)
                                            <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                        @endforeach
                                    @endcan
                                </select>
                            </div>

                            <!-- طريقة الدفع -->
                            <div class="col-lg-3 mg-t-10">
                                <label class="form-label font-weight-bold text-muted">{{ __('home.paymentmethod') }}</label>
                                <select class="form-control" name="pay" required>
                                    <option value="-">{{ __('home.paymentmethod') }}</option>
                                    <option value="Cash">{{ __('report.cash') }}</option>
                                    <option value="Shabka">{{ __('report.shabka') }}</option>
                                    <option value="Bank_transfer">{{ __('home.Bank_transfer') }}</option>
                                    <option value="Credit">{{ __('report.credit') }}</option>
                                    <option value="Partition">{{ __('home.Partition of the amount') }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- زر البحث -->
                        <div class="d-flex justify-content-center mt-4">
                            <button type="submit" class="btn btn-success px-4 py-2 shadow-sm" style="border-radius: 8px;">
                                {{ __('home.search') }}
                                <i class="las la-search ml-1" style="font-size: 16px;"></i>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- محتوى الجدول والنتائج -->
                @if (isset($Invoices))
                    <div class="card-body pt-0">
                        @php
                            $avt = App\Models\Avt::find(1);
                            $saleavt = $avt ? $avt->AVT : 0;

                            // استخدام المجاميع المحسوبة مباشرة عبر SQL لكامل نتائج البحث بدقة وسرعة
                            $totalCashAmount         = $totals->total_cash ?? 0;
                            $totalNetworkAmount      = $totals->total_network ?? 0;
                            $totalBankTransferAmount = $totals->total_bank_transfer ?? 0;
                            $totalCreditAmount       = $totals->total_credit ?? 0;
                            $total                   = $totals->grand_total ?? 0;
                            $totaldiscount           = $totals->total_discount ?? 0;

                            $startat = $startat ?? $start_at ?? '';
                            $endat   = $endat ?? $end_at ?? '';
                        @endphp

                        <!-- جدول عرض الفواتير -->
                        <div class="table-responsive hoverable-table mt-3">
                          <table class="table text-md-nowrap table-hover border-top-0" id="salesReportTable" style="text-align: center;">
                                <thead>
                                    <tr class="bg-light">
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.Invoice_no') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.sallerName') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.clietName') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.date') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.branch') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.total') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.paymentmethod') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('report.cash') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('report.shabka') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.bank_transfer') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('report.credit') }}</th>
                                        <th style="color: #FF4F1F; font-weight: bold;">{{ __('home.operations') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($Invoices as $product)
                                        @php
                                            $cashAmount    = $product->cashamount ?? 0;
                                            $networkAmount = $product->bankamount ?? 0;
                                            $Bank_transfer = $product->Bank_transfer ?? 0;
                                            $creditAmount  = $product->creaditamount ?? 0;

                                            // شامل التحويل البنكي ضمن إجمالي الفاتورة
                                            $invoiceTotal = $cashAmount + $networkAmount + $Bank_transfer + $creditAmount;

                                            $pays = match($product->Pay) {
                                                'Cash' => __('report.cash'),
                                                'Shabka' => __('report.shabka'),
                                                'Credit' => __('report.credit'),
                                                'Bank_transfer' => __('home.Bank_transfer'),
                                                default => __('home.Partition of the amount'),
                                            };
                                        @endphp
                                        <tr>
                                            <td>{{ $product->id }}</td>
                                            <td>{{ $product->user->name ?? '-' }}</td>
                                            <td dir="ltr">{{ $product->customer->name ?? '-' }}</td>
                                            <td>{{ $product->created_at }}</td>
                                            <td>{{ $product->branch->name ?? '-' }}</td>
                                            <td class="font-weight-bold text-success">{{ number_format($invoiceTotal, 2) }}</td>
                                            <td>
                                                <span class="badge badge-pill badge-light px-2 py-1">{{ $pays }}</span>
                                            </td>
                                            <td>{{ $cashAmount > 0 ? number_format($cashAmount, 2) : '-' }}</td>
                                            <td>{{ $networkAmount > 0 ? number_format($networkAmount, 2) : '-' }}</td>
                                            <td>{{ $Bank_transfer > 0 ? number_format($Bank_transfer, 2) : '-' }}</td>
                                            <td>{{ $creditAmount > 0 ? number_format($creditAmount, 2) : '-' }}</td>
                                            <td>
                                                <a class="btn btn-sm btn-outline-primary" href="{{ url('showInvoiceRecent/' . $product->id) }}">
                                                    <i class="fas fa-print ml-1"></i> {{ __('home.show') }}
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- ترقيم الصفحات (Pagination) -->
                        <div class="d-flex justify-content-between align-items-center mt-3 mb-3 flex-wrap">
                            <div class="text-muted font-weight-bold">
                                عرض {{ $Invoices->firstItem() ?? 0 }} إلى {{ $Invoices->lastItem() ?? 0 }} من إجمالي {{ $Invoices->total() }} فاتورة
                            </div>
                            <div>
                                {{ $Invoices->links('pagination::bootstrap-4') }}
                            </div>
                        </div>

                        <!-- جدول إجمالي المبالغ حسب طريقة الدفع لكامل نتائج البحث -->
                        <div class="row justify-content-end mt-4">
                            <div class="col-md-8">
                                <div class="table-responsive">
                                    <table class="table table-bordered text-center bg-light" style="border-radius: 8px; overflow: hidden;">
                                        <thead class="bg-primary text-white">
                                            <tr>
                                                <th>{{ __('report.cash') }}</th>
                                                <th>{{ __('report.shabka') }}</th>
                                                <th>{{ __('home.bank_transfer') }}</th>
                                                <th>{{ __('report.credit') }}</th>
                                                <th>{{ __('report.totalallprice') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr>
                                                <td class="font-weight-bold">{{ number_format($totalCashAmount, 2) }}</td>
                                                <td class="font-weight-bold">{{ number_format($totalNetworkAmount, 2) }}</td>
                                                <td class="font-weight-bold">{{ number_format($totalBankTransferAmount, 2) }}</td>
                                                <td class="font-weight-bold">{{ number_format($totalCreditAmount, 2) }}</td>
                                                <td class="text-success font-weight-bold">{{ number_format($total, 2) }}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- أزرار التصدير والطباعة -->
                        @php
                            $printPay = is_array($pay ?? null) ? $pay : [0 => ($pay ?? '-'), 1 => '-'];
                            $printCustomerId = $customer_id ?? ($UserId ?? '-');
                        @endphp

                        <div class="d-flex justify-content-center mt-4 mb-3 flex-wrap">
                            <!-- زر تصدير إكسيل -->
                            <a class="btn btn-success px-4 py-2 shadow-sm text-white d-flex align-items-center ml-2 mb-2"
                               style="background-color: #28a745; border-radius: 8px; font-size: 16px;"
                               href="{{ url('printInvoicesReport_export/' . ($printPay[1] ?? '-') . '/' . ($printPay[0] ?? '-') . '/' . $startat . '/' . $endat . '/' . $printCustomerId) }}">
                                <i class="fas fa-file-excel ml-2" style="font-size: 18px;"></i>
                                تصدير إكسيل (Excel)
                            </a>

                            <a class="btn btn-info px-4 py-2 shadow-sm text-white d-flex align-items-center ml-2 mb-2"
                               style="background-color: #419BB2; border-radius: 8px; font-size: 16px;"
                               href="{{ url('printInvoicesReport/' . ($printPay[1] ?? '-') . '/' . ($printPay[0] ?? '-') . '/' . $startat . '/' . $endat . '/' . $printCustomerId) }}">
                                <i class="fas fa-print ml-2" style="font-size: 18px;"></i>
                                {{ __('home.print') }}
                            </a>

                            <a class="btn btn-info px-4 py-2 shadow-sm text-white d-flex align-items-center mb-2"
                               style="background-color: #419BB2; border-radius: 8px; font-size: 16px;"
                               href="{{ url('printInvoicesReportdetails/' . ($printPay[1] ?? '-') . '/' . ($printPay[0] ?? '-') . '/' . $startat . '/' . $endat . '/' . $printCustomerId) }}">
                                <i class="fas fa-print ml-2" style="font-size: 18px;"></i>
                                {{ __('home.Print_without_details') }}
                            </a>
                        </div>
                    </div>
                @endif

            </div>
        </div>
    </div>
    <!-- row closed -->

@endsection

@section('js')
    <!-- Internal Data tables -->
    <script src="{{ URL::asset('assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datative/js/dataTables.dataTables.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.responsive.min.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/datatable/js/dataTables.bootstrap4.js') }}"></script>
    <script src="{{ URL::asset('assets/js/table-data.js') }}"></script>

    <!-- Plugins -->
    <script src="{{ URL::asset('assets/plugins/jquery-ui/ui/widgets/datepicker.js') }}"></script>
    <script src="{{ URL::asset('assets/plugins/select2/js/select2.min.js') }}"></script>
    <script src="{{ URL::asset('assets/js/form-elements.js') }}"></script>

    <script>
        $(document).ready(function() {
            // تهيئة حقول التاريخ
            $('.fc-datepicker').datepicker({
                dateFormat: 'yy-mm-dd'
            });

            // تفعيل Select2
            $('.select2').select2({
                width: '100%'
            });

            // تهيئة جدول الفواتير مع الحفاظ على الترقيم بواسطة لارافيل
            if ($('#salesReportTable').length) {
                $('#salesReportTable').DataTable({
                    paging: false,
                    info: false,
                    searching: true,
                    responsive: true,
                    order: [],
                    language: {
                        searchPlaceholder: 'بحث في الصفحة الحالية...',
                        sSearch: '',
                    }
                });
            }

            // إخفاء التنبيهات تلقائياً
            setTimeout(function() {
                $('.alert').fadeOut(500);
            }, 4000);
        });
    </script>
@endsection