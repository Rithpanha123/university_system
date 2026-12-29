<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\MoneyType;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\UniversityStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $payments = Payment::query()
            ->with(['student', 'invoice', 'paymentMethod', 'moneyType'])
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = '%' . mb_strtolower($request->string('search')->toString()) . '%';

                $query->where(function ($paymentQuery) use ($search) {
                    $paymentQuery->whereRaw('LOWER(receipt_number) LIKE ?', [$search])
                        ->orWhereHas('student', function ($studentQuery) use ($search) {
                            $studentQuery->whereRaw('LOWER(student_code) LIKE ?', [$search])
                                ->orWhereRaw("LOWER(COALESCE(s_name_kh, '')) LIKE ?", [$search])
                                ->orWhereRaw("LOWER(COALESCE(s_name_en, '')) LIKE ?", [$search]);
                        });
                });
            })
            ->orderByDesc('payment_id')
            ->paginate(10)
            ->withQueryString();

        return view('layouts.payments.index', compact('payments'));
    }

    public function create()
    {
        return view('layouts.payments.form', $this->formData(new Payment()));
    }

    public function store(Request $request)
    {
        $payment = new Payment($this->validatedData($request));
        $payment->created_at = now();
        $payment->created_by = Auth::id();
        $payment->save();

        return redirect()
            ->route('payments.index')
            ->with('success', 'បានបញ្ចូលការបង់ប្រាក់ដោយជោគជ័យ។');
    }

    public function edit(Payment $payment)
    {
        return view('layouts.payments.form', $this->formData($payment));
    }

    public function update(Request $request, Payment $payment)
    {
        $payment->update($this->validatedData($request, $payment));

        return redirect()
            ->route('payments.index')
            ->with('success', 'បានកែប្រែការបង់ប្រាក់ដោយជោគជ័យ។');
    }

    public function destroy(Payment $payment)
    {
        $payment->delete();

        return redirect()
            ->route('payments.index')
            ->with('success', 'បានលុបការបង់ប្រាក់ដោយជោគជ័យ។');
    }

    private function formData(Payment $payment): array
    {
        return [
            'payment' => $payment,
            'students' => UniversityStudent::query()
                ->orderBy('student_code')
                ->get(['student_id', 'student_code', 's_name_kh', 's_name_en']),
            'invoices' => Invoice::query()
                ->with('student')
                ->orderByDesc('invoice_id')
                ->get(['invoice_id', 'invoice_number', 'student_id', 'net_amount']),
            'paymentMethods' => PaymentMethod::query()->orderBy('payment_method_name')->get(),
            'moneyTypes' => MoneyType::query()->orderBy('money_type_name')->get(),
        ];
    }

    private function validatedData(Request $request, ?Payment $payment = null): array
    {
        $receiptNumberRule = Rule::unique('payments', 'receipt_number');
        if ($payment) {
            $receiptNumberRule->ignore($payment->payment_id, 'payment_id');
        }

        return $request->validate([
            'receipt_number' => ['required', 'string', 'max:50', $receiptNumberRule],
            'student_id' => ['required', 'integer', Rule::exists('university_students', 'student_id')],
            'invoice_id' => [
                'required',
                'integer',
                Rule::exists('invoices', 'invoice_id')
                    ->where(fn ($query) => $query->where('student_id', $request->input('student_id'))),
            ],
            'paid_amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'payment_date' => ['required', 'date'],
            'payment_method_id' => ['required', 'integer', Rule::exists('payment_methods', 'payment_method_id')],
            'money_type_id' => ['required', 'integer', Rule::exists('money_types', 'money_type_id')],
            'bank_transaction_ref' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
