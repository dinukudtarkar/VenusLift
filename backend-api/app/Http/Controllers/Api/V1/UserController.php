<?php

namespace App\Http\Controllers\Api\V1;

use App\DTOs\UserData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreUserRequest;
use App\Http\Requests\Api\V1\UpdateUserRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Http\Resources\Api\V1\UserLoginSessionResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Users', description: 'Manage user records')]
class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    #[OA\Get(path: '/api/v1/users', summary: 'List users', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')), new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100))], responses: [new OA\Response(response: 200, description: 'Paginated user list')])]
    public function index(Request $request): JsonResponse
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);
        $page = $this->users->paginate($perPage);
        $data = $page->getCollection()->map(fn (User $user) => UserResource::make($user)->resolve())->all();

        return api_success($data, 'Users retrieved successfully.', meta: [
            'pagination' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ]);
    }

    #[OA\Post(path: '/api/v1/users', summary: 'Create a user', tags: ['Users'], security: [['bearerAuth' => []]], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(required: ['name', 'email', 'password'], properties: [new OA\Property(property: 'role_id', type: 'integer', nullable: true), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password')])) , responses: [new OA\Response(response: 201, description: 'User created')])]
    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = $this->users->create(UserData::fromValidated($request->validated()));

        return api_success(UserResource::make($user)->resolve(), 'User created successfully.', 201);
    }

    #[OA\Get(path: '/api/v1/users/{user}', summary: 'Get a user', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'User details'), new OA\Response(response: 404, description: 'User not found')])]
    public function show(User $user): JsonResponse
    {
        return api_success(UserResource::make($user->load('role'))->resolve(), 'User retrieved successfully.');
    }

    #[OA\Put(path: '/api/v1/users/{user}', summary: 'Update a user', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'role_id', type: 'integer', nullable: true), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password')])) , responses: [new OA\Response(response: 200, description: 'User updated')])]
    #[OA\Patch(path: '/api/v1/users/{user}', summary: 'Partially update a user', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'role_id', type: 'integer', nullable: true), new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'email', type: 'string', format: 'email'), new OA\Property(property: 'password', type: 'string', format: 'password')])) , responses: [new OA\Response(response: 200, description: 'User updated')])]
    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $user = $this->users->update($user, UserData::fromValidated($request->validated()));

        return api_success(UserResource::make($user)->resolve(), 'User updated successfully.');
    }

    #[OA\Delete(path: '/api/v1/users/{user}', summary: 'Delete a user', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'User deleted')])]
    public function destroy(User $user): JsonResponse
    {
        $this->users->delete($user);

        return api_success(null, 'User deleted successfully.');
    }

    #[OA\Get(path: '/api/v1/users/{user}/login-history', summary: 'List a user’s login and logout history', tags: ['Users'], security: [['bearerAuth' => []]], parameters: [new OA\Parameter(name: 'user', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Login session history')])]
    public function loginHistory(User $user): JsonResponse
    {
        $sessions = $user->loginSessions()->latest('logged_in_at')->paginate(20);
        $data = $sessions->getCollection()
            ->map(fn ($session) => UserLoginSessionResource::make($session)->resolve())
            ->all();

        return api_success($data, 'User login history retrieved successfully.', meta: [
            'pagination' => [
                'current_page' => $sessions->currentPage(),
                'last_page' => $sessions->lastPage(),
                'per_page' => $sessions->perPage(),
                'total' => $sessions->total(),
            ],
        ]);
    }
}
