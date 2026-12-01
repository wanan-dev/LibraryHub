<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\StoreLoanRequest;
use App\Http\Requests\Loan\UpdateLoanRequest;
use App\Models\Book;
use App\Models\Loan;
use App\Models\User;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LoanController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    public function index(Request $request): JsonResponse|View
    {
        abort_unless($request->user()->active, 403);
        $loans = Loan::query()->with(['book', 'user:id,name,email'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->boolean('overdue'), fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->paginate(15);

        if (! $request->expectsJson()) {
            return view('loans.index', compact('loans'));
        }

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    public function show(Request $request, Loan $loan): JsonResponse|View
    {
        $loan = $loan->load(['book', 'user:id,name,email']);
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $loan->user_id === $request->user()->id), 403);
        if (! $request->expectsJson()) {
            return view('loans.show', compact('loan'));
        }

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    public function store(StoreLoanRequest $request): JsonResponse|RedirectResponse
    {
        $loan = $this->service->create($request->validated());

        if (! $request->expectsJson()) {
            return redirect()->route('loans.index')->with('success', 'Книгу видано!');
        }

        return response()->json(['status' => 'created', 'data' => $loan], 201);
    }

    public function returnBook(Request $request, Loan $loan): JsonResponse|RedirectResponse
    {
        $loan = $this->service->returnBook($loan);

        if (! $request->expectsJson()) {
            return redirect()->route('loans.index')->with('success', 'Книгу повернено!');
        }

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    public function create(): View
    {
        $books = Book::where('active', true)->where('available_copies', '>', 0)->orderBy('title')->get();
        $readers = User::where('active', true)->where('role', 'reader')->orderBy('name')->get();

        return view('loans.create', compact('books', 'readers'));
    }

    public function edit(Loan $loan): View
    {
        $loan = $loan->load(['book', 'user']);
        abort_if($loan->returned_at !== null, 409, 'Видачу завершено.');

        return view('loans.edit', compact('loan'));
    }

    public function update(UpdateLoanRequest $request, Loan $loan): JsonResponse|RedirectResponse
    {
        $this->service->update($loan, $request->validated());

        if ($request->expectsJson()) {
            return response()->json(['status' => 'success', 'data' => $loan]);
        }

        return redirect()->route('loans.index')->with('success', 'Строк повернення оновлено!');
    }
}
