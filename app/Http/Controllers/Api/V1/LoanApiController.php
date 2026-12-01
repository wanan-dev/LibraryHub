<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Loan\StoreLoanRequest;
use App\Http\Requests\Loan\UpdateLoanRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class LoanApiController extends Controller
{
    public function __construct(private readonly LoanService $service) {}

    #[OA\Get(
        path: '/loans',
        summary: 'Перелік',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
        ]
    )]
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->active, 403);
        $loans = Loan::query()->with(['book', 'user:id,name,email'])
            ->when($request->user()->role !== 'admin', fn ($query) => $query->where('user_id', $request->user()->id))
            ->when($request->boolean('overdue'), fn ($query) => $query->whereNull('returned_at')->where('due_at', '<', now()))
            ->paginate(15);

        return response()->json(['status' => 'success', 'data' => $loans]);
    }

    #[OA\Get(
        path: '/loans/{loan}',
        summary: 'Перегляд',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'loan', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
        ]
    )]
    public function show(Request $request, Loan $loan): JsonResponse
    {
        $loan = $loan->load(['book', 'user:id,name,email']);
        abort_unless($request->user()->active && ($request->user()->role === 'admin' || $loan->user_id === $request->user()->id), 403);

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    #[OA\Post(
        path: '/loans',
        summary: 'Створення',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['book_id', 'user_id', 'due_at'], properties: [
            new OA\Property(property: 'book_id', type: 'integer', example: 1),
            new OA\Property(property: 'user_id', type: 'integer', example: 1),
            new OA\Property(property: 'due_at', type: 'string', example: '2027-01-15'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function store(StoreLoanRequest $request): JsonResponse
    {
        $loan = $this->service->create($request->validated());

        return response()->json(['status' => 'created', 'data' => $loan], 201);
    }

    #[OA\Post(
        path: '/loans/{loan}/return',
        summary: 'Повернення книги',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'loan', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function returnBook(Request $request, Loan $loan): JsonResponse
    {
        $loan = $this->service->returnBook($loan);

        return response()->json(['status' => 'success', 'data' => $loan]);
    }

    #[OA\Put(
        path: '/loans/{loan}',
        summary: 'Оновлення строку',
        tags: ['Видачі'],
        security: [['bearerAuth' => []]],
        parameters: [new OA\Parameter(name: 'loan', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['due_at'], properties: [
            new OA\Property(property: 'due_at', type: 'string', example: '2027-01-15'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Успішно'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
            new OA\Response(response: 403, description: 'Доступ заборонено'),
            new OA\Response(response: 404, description: 'Не знайдено'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
            new OA\Response(response: 409, description: 'Операція обмежена історією видач'),
        ]
    )]
    public function update(UpdateLoanRequest $request, Loan $loan): JsonResponse
    {
        $this->service->update($loan, $request->validated());

        return response()->json(['status' => 'success', 'data' => $loan]);
    }
}
