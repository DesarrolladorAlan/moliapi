<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use OpenApi\Attributes as OA;

#[OA\Tag(name: "Roles y Permisos", description: "Gestión de roles y permisos (solo admin)")]
class RoleController extends Controller
{
    /**
     * Listar todos los roles con sus permisos.
     */
    #[OA\Get(
        path: "/api/roles",
        summary: "Listar todos los roles",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        responses: [
            new OA\Response(response: 200, description: "Lista de roles obtenida exitosamente"),
            new OA\Response(response: 401, description: "No autenticado"),
            new OA\Response(response: 403, description: "No autorizado")
        ]
    )]
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->get();

        return $this->successResponse($roles, 'Roles obtenidos exitosamente');
    }

    /**
     * Crear un nuevo rol.
     */
    #[OA\Post(
        path: "/api/roles",
        summary: "Crear un nuevo rol",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "editor"),
                    new OA\Property(
                        property: "permissions",
                        type: "array",
                        items: new OA\Items(type: "string"),
                        example: ["view-dashboard"]
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: "Rol creado exitosamente"),
            new OA\Response(response: 422, description: "Error de validación")
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:roles,name'],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $request->name]);

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return $this->createdResponse(
            $role->load('permissions'),
            'Rol creado exitosamente'
        );
    }

    /**
     * Mostrar un rol específico con sus permisos.
     */
    #[OA\Get(
        path: "/api/roles/{id}",
        summary: "Ver un rol específico",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Rol obtenido exitosamente"),
            new OA\Response(response: 404, description: "Rol no encontrado")
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $role = Role::with('permissions')->findOrFail($id);

        return $this->successResponse($role, 'Rol obtenido exitosamente');
    }

    /**
     * Actualizar un rol existente.
     */
    #[OA\Put(
        path: "/api/roles/{id}",
        summary: "Actualizar un rol",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: "name", type: "string", example: "editor"),
                    new OA\Property(
                        property: "permissions",
                        type: "array",
                        items: new OA\Items(type: "string"),
                        example: ["view-dashboard", "manage-users"]
                    )
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Rol actualizado exitosamente"),
            new OA\Response(response: 404, description: "Rol no encontrado"),
            new OA\Response(response: 422, description: "Error de validación")
        ]
    )]
    public function update(Request $request, int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => ['sometimes', 'string', 'max:255', 'unique:roles,name,' . $role->id],
            'permissions' => ['sometimes', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if ($request->has('name')) {
            $role->update(['name' => $request->name]);
        }

        if ($request->has('permissions')) {
            $role->syncPermissions($request->permissions);
        }

        return $this->successResponse(
            $role->load('permissions'),
            'Rol actualizado exitosamente'
        );
    }

    /**
     * Eliminar un rol.
     */
    #[OA\Delete(
        path: "/api/roles/{id}",
        summary: "Eliminar un rol",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        responses: [
            new OA\Response(response: 200, description: "Rol eliminado exitosamente"),
            new OA\Response(response: 404, description: "Rol no encontrado")
        ]
    )]
    public function destroy(int $id): JsonResponse
    {
        $role = Role::findOrFail($id);

        // Prevent deletion of core roles
        if (in_array($role->name, ['admin', 'user', 'moderator'])) {
            return $this->errorResponse('No se puede eliminar un rol del sistema', 403);
        }

        $role->delete();

        return $this->successResponse(message: 'Rol eliminado exitosamente');
    }

    /**
     * Asignar un rol a un usuario.
     */
    #[OA\Post(
        path: "/api/users/{id}/assign-role",
        summary: "Asignar rol a un usuario",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "ID del usuario",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["role"],
                properties: [
                    new OA\Property(property: "role", type: "string", example: "moderator")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Rol asignado exitosamente"),
            new OA\Response(response: 404, description: "Usuario o rol no encontrado"),
            new OA\Response(response: 422, description: "Error de validación")
        ]
    )]
    public function assignRole(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = User::findOrFail($id);
        $user->assignRole($request->role);

        return $this->successResponse(
            [
                'user' => $user->load('roles'),
            ],
            'Rol asignado exitosamente'
        );
    }

    /**
     * Quitar un rol de un usuario.
     */
    #[OA\Post(
        path: "/api/users/{id}/remove-role",
        summary: "Quitar rol de un usuario",
        tags: ["Roles y Permisos"],
        security: [["oauth2" => ["admin"]]],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "ID del usuario",
                required: true,
                schema: new OA\Schema(type: "integer")
            )
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["role"],
                properties: [
                    new OA\Property(property: "role", type: "string", example: "moderator")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: "Rol removido exitosamente"),
            new OA\Response(response: 404, description: "Usuario no encontrado"),
            new OA\Response(response: 422, description: "Error de validación")
        ]
    )]
    public function removeRole(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'role' => ['required', 'string', 'exists:roles,name'],
        ]);

        $user = User::findOrFail($id);
        $user->removeRole($request->role);

        return $this->successResponse(
            [
                'user' => $user->load('roles'),
            ],
            'Rol removido exitosamente'
        );
    }
}
