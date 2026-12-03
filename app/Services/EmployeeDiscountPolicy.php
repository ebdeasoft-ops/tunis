<?php

namespace App\Services;

use App\Models\BranchEmployeeDiscountSetting;
use App\Models\User;
use App\Models\UserEmployeeDiscountLimit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmployeeDiscountPolicy
{
    public function limits(User $user, int $branchId): array
    {
        $branchSettings = BranchEmployeeDiscountSetting::where('branchs_id', $branchId)->first();
        $override = UserEmployeeDiscountLimit::where('branchs_id', $branchId)
            ->where('user_id', $user->id)
            ->value('discount_limit');

        return [
            'max_discount_percent' => $override !== null
                ? (float) $override
                : (float) ($branchSettings->default_max_discount ?? 15),
            'manager_approval_threshold' => $branchSettings?->manager_approval_threshold,
            'is_custom' => $override !== null,
        ];
    }

    /** Validate line and invoice discounts, then verify manager approval when required. */
    public function authorizeRequest(Request $request, User $user, int $branchId, float $vatRate): array
    {
        $limits = $this->limits($user, $branchId);
        $maxRate = (float) $limits['max_discount_percent'];
        $approvalThreshold = $limits['manager_approval_threshold'];
        $lines = $request->input('products', []);

        if (!is_array($lines)) {
            throw ValidationException::withMessages(['products' => 'بيانات الأصناف غير صحيحة.']);
        }

        $gross = 0.0;
        $discount = 0.0;
        $highestLineRate = 0.0;
        $normalizedLines = [];
        foreach ($lines as $line) {
            if (!is_array($line)) {
                continue;
            }

            $price = $this->number($line['price'] ?? $line['PriceWithoudTax'] ?? 0);
            $quantity = $this->number($line['quentity'] ?? $line['quantity'] ?? 0);
            $lineGross = max(0, $price * $quantity);
            $rawDiscount = $line['discound'] ?? $line['discount'] ?? 0;
            $lineDiscount = $this->discountAmount($rawDiscount, $line['discount_type'] ?? $line['discount_mode'] ?? null, $lineGross);

            if ($lineDiscount < 0) {
                throw ValidationException::withMessages(['products' => 'لا يمكن أن يكون الخصم سالبًا.']);
            }

            $gross += $lineGross;
            $discount += $lineDiscount;
            $line['discound'] = round($lineDiscount, 2);
            if (array_key_exists('discount', $line)) {
                $line['discount'] = round($lineDiscount, 2);
            }
            unset($line['discount_type'], $line['discount_mode']);
            $normalizedLines[] = $line;
            if ($lineGross > 0) {
                $highestLineRate = max($highestLineRate, ($lineDiscount / $lineGross) * 100);
            } elseif ($lineDiscount > 0) {
                $highestLineRate = 100;
            }
        }

        $invoiceDiscountInput = $request->input('discound_on_invoice', 0);
        $invoiceDiscountType = $request->input('invoice_discount_type', $request->input('discound_on_invoice_type'));
        $invoiceDiscountIsPercent = str_contains((string) $invoiceDiscountInput, '%')
            || in_array(strtolower((string) $invoiceDiscountType), ['percent', 'percentage', '%'], true);
        $invoiceDiscount = $this->discountAmount(
            $invoiceDiscountInput,
            $invoiceDiscountType,
            $gross
        );

        // Invoice level discount is entered as a VAT-inclusive amount in both screens.
        if (!$invoiceDiscountIsPercent) {
            $invoiceDiscount = $invoiceDiscount / (1 + max(0, $vatRate));
        }

        $totalDiscount = $discount + $invoiceDiscount;
        $overallRate = $gross > 0 ? ($totalDiscount / $gross) * 100 : ($totalDiscount > 0 ? 100 : 0);
        $actualRate = max($highestLineRate, $overallRate);

        if ($actualRate > $maxRate + 0.0001) {
            $formattedMax = number_format($maxRate, 2, '.', '');
            throw ValidationException::withMessages([
                'discount' => "تجاوز الخصم الحد المسموح لك ({$formattedMax}%). خفّض الخصم قبل الحفظ.",
            ]);
        }

        // Store percentages as money amounts so existing invoice arithmetic remains consistent.
        $request->merge([
            'products' => $normalizedLines,
            'discound_on_invoice' => round($invoiceDiscount * (1 + max(0, $vatRate)), 2),
            'totaldiscound' => round($totalDiscount, 2),
        ]);

        $approvedBy = null;
        if ($approvalThreshold !== null && $actualRate > (float) $approvalThreshold + 0.0001) {
            $manager = User::where('email', $request->input('manager_approval_email'))
                ->where('branchs_id', $branchId)
                ->where('active', 1)
                ->first();

            $validManager = $manager
                && $manager->id !== $user->id
                && $manager->can('Approve employee discounts')
                && Hash::check((string) $request->input('manager_approval_password'), $manager->password);

            if (!$validManager) {
                throw ValidationException::withMessages([
                    'manager_approval' => 'هذه النسبة تتطلب موافقة مدير من نفس الفرع. أدخل بريد المدير وكلمة مروره المعتمدين.',
                ]);
            }

            $approvedBy = $manager->id;
        }

        return [
            'actual_rate' => round($actualRate, 4),
            'approved_by' => $approvedBy,
            'approved_at' => $approvedBy ? now() : null,
        ];
    }

    private function discountAmount($value, $type, float $base): float
    {
        $raw = trim((string) $value);
        $percent = str_contains($raw, '%');
        $amount = $this->number(str_replace('%', '', $raw));
        $mode = strtolower((string) $type);

        if ($percent || in_array($mode, ['percent', 'percentage', '%'], true)) {
            return $base * ($amount / 100);
        }

        return $amount;
    }

    private function number($value): float
    {
        if (is_string($value)) {
            $value = str_replace([',', ' '], '', $value);
        }

        return is_numeric($value) ? (float) $value : 0.0;
    }
}
