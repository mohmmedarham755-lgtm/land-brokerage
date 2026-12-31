<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreExpenseRequest;
use App\Http\Requests\Admin\UpdateExpenseRequest;
use App\Models\ActivityLog;
use App\Models\Expense;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminExpensesController extends Controller
{
    public function index(Request $request): View
    {
        $query = Expense::query()->with('recorder');

        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search): void {
                $q->where('category', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category')) {
            $query->where('category', $request->string('category'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date('date_to'));
        }

        $expenses = $query->latest('expense_date')
            ->latest('created_at')
            ->paginate(10)
            ->withQueryString();

        $categories = Expense::query()->distinct()->pluck('category');

        return view('admin.expenses.index', compact('expenses', 'categories'));
    }

    public function create(): View
    {
        return view('admin.expenses.create');
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated): void {
            $expense = Expense::query()->create(array_merge($validated, [
                'recorded_by' => Auth::id(),
            ]));

            ActivityLog::query()->create([
                'user_id' => Auth::id(),
                'event' => 'expense.created',
                'properties' => [
                    'expense_id' => $expense->id,
                    'category' => $expense->category,
                    'amount' => $expense->amount,
                    'currency' => $expense->currency,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()
            ->route('admin.expenses.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.expense_created_successfully'));
    }

    public function show(string $locale, Expense $expense): View
    {
        $expense->load('recorder');

        return view('admin.expenses.show', compact('expense'));
    }

    public function edit(string $locale, Expense $expense): View
    {
        return view('admin.expenses.edit', compact('expense'));
    }

    public function update(UpdateExpenseRequest $request, string $locale, Expense $expense): RedirectResponse
    {
        $validated = $request->validated();

        $previous = [
            'category' => $expense->category,
            'description' => $expense->description,
            'amount' => $expense->amount,
            'currency' => $expense->currency,
            'expense_date' => $expense->expense_date?->toDateString(),
            'reference_number' => $expense->reference_number,
            'receipt_path' => $expense->receipt_path,
        ];

        DB::transaction(function () use ($validated, $expense, $previous): void {
            $expense->update($validated);

            ActivityLog::query()->create([
                'user_id' => Auth::id(),
                'event' => 'expense.updated',
                'properties' => [
                    'expense_id' => $expense->id,
                    'previous' => $previous,
                    'current' => $validated,
                ],
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        });

        return redirect()
            ->route('admin.expenses.index', ['locale' => app()->getLocale()])
            ->with('success', __('ui.expense_updated_successfully'));
    }
}
