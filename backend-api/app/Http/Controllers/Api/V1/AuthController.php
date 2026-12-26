<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\LoginData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Http\Requests\Api\V1\RegisterRequest;
use App\Http\Resources\Api\V1\UserLoginSessionResource;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Authentication', description: 'Register and manage bearer-token sessions')]
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    #[OA\Post(path: '/api/v1/auth/register', summary: 'Register a citizen account', tags: ['Authentication'], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'email', 'password'], properties: [new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password'), new OA\Property(property: 'device_name', type: 'string')])) , responses: [new OA\Response(response: 201, description: 'Account created and logged in')])]
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->auth->register($request->validated(), $request);

        return api_success([
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'expires_at' => $result['expires_at'],
            'user' => UserResource::make($result['user'])->resolve(),
        ], 'Account created successfully.', 201);
    }

    #[OA\Post(path: '/api/v1/auth/login', summary: 'Log in and receive an access token', tags: ['Authentication'], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['email', 'password'], properties: [new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password'), new OA\Property(property: 'device_name', type: 'string')])) , responses: [new OA\Response(response: 200, description: 'Logged in'), new OA\Response(response: 401, description: 'Invalid credentials')])]
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->auth->login(LoginData::fromValidated($request->validated()), $request);

        if ($result === null) {
            return api_error('Invalid email or password.', 401);
        }

        return api_success([
            'access_token' => $result['access_token'],
            'token_type' => $result['token_type'],
            'expires_at' => $result['expires_at'],
            'user' => UserResource::make($result['user'])->resolve(),
        ], 'Logged in successfully.');
    }

    #[OA\Post(path: '/api/v1/auth/logout', summary: 'Log out the current token', tags: ['Authentication'], security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Token revoked and logout time recorded'), new OA\Response(response: 401, description: 'Unauthenticated')])]
    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return api_error('Unauthenticated.', 401);
        }

        $this->auth->logout($user, $request);

        return api_success(null, 'Logged out successfully.');
    }

    #[OA\Get(path: '/api/v1/auth/me', summary: 'Get the authenticated user', tags: ['Authentication'], security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Authenticated user')])]
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return api_error('Unauthenticated.', 401);
        }

        return api_success(UserResource::make($user->load('role'))->resolve(), 'Authenticated user retrieved.');
    }

    #[OA\Get(path: '/api/v1/auth/sessions', summary: 'List login and logout history for the authenticated user', tags: ['Authentication'], security: [['bearerAuth' => []]], responses: [new OA\Response(response: 200, description: 'Login session history')])]
    public function sessions(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return api_error('Unauthenticated.', 401);
        }

        $sessions = $user->loginSessions()->latest('logged_in_at')->paginate(20);
        $data = $sessions->getCollection()
            ->map(fn ($session) => UserLoginSessionResource::make($session)->resolve())
            ->all();

        return api_success($data, 'Login history retrieved successfully.', meta: [
            'pagination' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
        ]);
    }
}
