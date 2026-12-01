<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

class AuthController extends Controller
{
    #[OA\Post(
        path: '/register',
        summary: 'Реєстрація',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['name', 'email', 'password', 'password_confirmation'], properties: [
            new OA\Property(property: 'name', type: 'string', example: 'API Reader'),
            new OA\Property(property: 'email', type: 'string', example: 'api.reader@example.com', format: 'email'),
            new OA\Property(property: 'password', type: 'string', example: 'DemoPass123'),
            new OA\Property(property: 'password_confirmation', type: 'string', example: 'DemoPass123'),
        ])),
        responses: [
            new OA\Response(response: 201, description: 'Створено користувача'),
            new OA\Response(response: 422, description: 'Помилка валідації'),
        ]
    )]
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'reader',
            'active' => true,
        ]);

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('api-token')->plainTextToken,
        ], 201);
    }

    #[OA\Post(
        path: '/login',
        summary: 'Вхід та отримання токена',
        tags: ['Auth'],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(type: 'object', required: ['email', 'password'], properties: [
            new OA\Property(property: 'email', type: 'string', example: 'test@example.com', format: 'email'),
            new OA\Property(property: 'password', type: 'string', example: 'Test12345'),
        ])),
        responses: [
            new OA\Response(response: 200, description: 'Токен отримано'),
            new OA\Response(response: 422, description: 'Невірні дані'),
        ]
    )]
    public function login(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $user = User::where('email', $request->email)->first();
        if (! $user || ! $user->active || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages(['email' => ['Невірний email або пароль.']]);
        }

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('api-token')->plainTextToken,
        ]);
    }

    #[OA\Post(
        path: '/logout',
        summary: 'Вихід',
        tags: ['Auth'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Токен видалено'),
            new OA\Response(response: 401, description: 'Потрібна автентифікація'),
        ]
    )]
    public function logout(Request $request)
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return response()->json(['message' => 'Вихід виконано успішно.']);
    }
}
