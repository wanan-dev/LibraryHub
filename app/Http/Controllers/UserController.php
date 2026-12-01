<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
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

    public function show(Request $request, string $id): JsonResponse|View
    {
        $item = User::with('loans.book')->findOrFail((int) $id);
        if (! $request->expectsJson()) {
            return view('records.show', $this->viewData() + compact('item'));
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function loans(Request $request, string $id): JsonResponse|View
    {
        $user = User::findOrFail((int) $id);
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

    public function edit(string $id): View
    {
        return view('records.form', $this->viewData() + ['item' => User::findOrFail((int) $id)]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $item = User::create($this->validated($request));
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача створено!');
        }

        return response()->json(['status' => 'created', 'data' => $item], 201);
    }

    public function update(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = User::findOrFail((int) $id);
        $data = $this->validated($request, $item->id);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $item->update($data);
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача оновлено!');
        }

        return response()->json(['status' => 'success', 'data' => $item]);
    }

    public function destroy(Request $request, string $id): JsonResponse|RedirectResponse
    {
        $item = User::findOrFail((int) $id);
        if ($item->loans()->exists()) {
            if (! $request->expectsJson()) {
                return redirect()->route('users.index')->with('error', 'Користувач має історію видач.');
            }

            return response()->json(['status' => 'error', 'message' => 'Користувач має історію видач.'], 409);
        }
        $item->delete();
        if (! $request->expectsJson()) {
            return redirect()->route('users.index')->with('success', 'Користувача видалено!');
        }

        return response()->json(['status' => 'deleted']);
    }

    private function validated(Request $request, ?int $id = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($id)],
            'role' => ['required', Rule::in(['reader', 'admin'])],
            'active' => ['required', 'boolean'],
            'password' => [$id ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
        ]);
    }
}
