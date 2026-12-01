<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $service) {}

    private function viewData(): array
    {
        return ['section' => 'users', 'heading' => 'Користувачі', 'fields' => ['name' => 'Ім’я', 'email' => 'Email', 'role' => 'Роль', 'active' => 'Активність']];
    }

    public function index(Request $request): JsonResponse|View
    {
        $items = User::withCount('loans')->orderByDesc('id')->paginate(15);
        if (! $request->expectsJson()) {
            return view('records.index', $this->viewData() + compact('items'));
        }

        return response()->json(['status' => 'success', 'data' => $items]);
    }

    public function show(Request $request, User $user): JsonResponse|View
    {
        $item = $user->load('loans.book');
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function loans(Request $request, User $user): JsonResponse|View
    {
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $request->user()->id === $user->id), 403);
        $loans = $user->loans()->with(['book', 'user'])->paginate(15);
        if (! $request->expectsJson()) {
            return view('loans.index', compact('loans', 'user'));
        }

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    public function create(): View
    {
        return view('records.form', $this->viewData() + ['item' => new User]);
    }

    public function edit(User $user): View
    {
        return view('records.form', $this->viewData() + ['item' => $user]);
    }

    public function store(UserRequest $request): JsonResponse|RedirectResponse
    {
        $item = $this->service->create($request->validated());
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item], 201);
    }

    public function update(UserRequest $request, User $user): JsonResponse|RedirectResponse
    {
        $item = $user;
        $this->service->update($item, $request->validated());
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $item = $user;
        if (! $this->service->delete($item)) {
            if (! $request->expectsJson()) {
                return redirect()->route('users.index')->with('error', 'Користувач має історію видач.');
            }

            return response()->json(['status' => 'error', 'message' => 'Користувач має історію видач.'], 409);
        }
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }
}
