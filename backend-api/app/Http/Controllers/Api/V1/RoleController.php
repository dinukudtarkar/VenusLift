<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RoleResource;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

#[OA\Tag(name: 'Roles', description: 'Read available user roles')]
class RoleController extends Controller
{
    #[OA\Get(path: '/api/v1/roles', summary: 'List roles', tags: ['Roles'], responses: [new OA\Response(response: 200, description: 'Available roles')])]
    public function index(): JsonResponse
    {
        $roles = Role::query()->orderBy('name')->get();

        return api_success(RoleResource::collection($roles)->resolve(), 'Roles retrieved successfully.');
    }

    #[OA\Get(path: '/api/v1/roles/{role}', summary: 'Get a role', tags: ['Roles'], parameters: [new OA\Parameter(name: 'role', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))], responses: [new OA\Response(response: 200, description: 'Role details'), new OA\Response(response: 404, description: 'Role not found')])]
    public function show(Role $role): JsonResponse
    {
        return api_success(RoleResource::make($role)->resolve(), 'Role retrieved successfully.');
    }
}
