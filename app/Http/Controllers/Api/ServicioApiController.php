<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

#[OA\Info(
    title: 'AppSalon API REST',
    version: '1.0.0',
    description: 'API RESTful para gestionar servicios de AppSalon'
)]
#[OA\Server(
    url: 'http://127.0.0.1:8000/api',
    description: 'Servidor Local AppSalon'
)]

#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'Sanctum',
    description: 'Ingresa el token devuelto por POST /api/login (sin escribir "Bearer " delante)'
)]
class ServicioApiController extends Controller
{
    #[OA\Get(
        path: '/servicios',
        summary: 'Obtener lista de servicios',
        description: 'Retorna todos los servicios disponibles en AppSalon',
        operationId: 'getServiciosList',
        tags: ['Servicios'],
        responses: [
            new OA\Response(response: 200, description: 'Lista de servicios obtenida exitosamente'),
        ]
    )]
    public function index()
    {
        $servicios = Servicio::all();

        return response()->json([
            'success' => true,
            'message' => 'Servicios obtenidos exitosamente',
            'data' => $servicios,
            'total' => $servicios->count(),
        ], 200);
    }

    #[OA\Get(
        path: '/servicios/{id}',
        summary: 'Obtener un servicio específico',
        description: 'Retorna los detalles de un servicio por su ID',
        operationId: 'getServicioById',
        tags: ['Servicios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'ID del servicio',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Servicio encontrado'),
            new OA\Response(response: 404, description: 'Servicio no encontrado'),
        ]
    )]
    public function show($id)
    {
        $servicio = Servicio::find($id);

        if (!$servicio) {
            return response()->json([
                'success' => false,
                'message' => 'Servicio no encontrado',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Servicio encontrado',
            'data' => $servicio,
        ], 200);
    }

    #[OA\Post(
        path: '/servicios',
        summary: 'Crear nuevo servicio',
        description: 'Registra un nuevo servicio en el catálogo',
        operationId: 'createServicio',
        tags: ['Servicios'],
        requestBody: new OA\RequestBody(
            required: true,
            description: 'Datos del servicio a crear',
            content: new OA\JsonContent(
                required: ['nombre', 'precio'],
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Corte Clásico'),
                    new OA\Property(property: 'precio', type: 'number', example: 25000),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 201, description: 'Servicio creado exitosamente'),
            new OA\Response(response: 422, description: 'Errores de validación'),
        ]
    )]
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'nombre' => 'required|string|max:255',
            'precio' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors(),
            ], 422);
        }

        $servicio = Servicio::create($request->only(['nombre', 'precio']));

        return response()->json([
            'success' => true,
            'message' => 'Servicio creado exitosamente',
            'data' => $servicio,
        ], 201);
    }

    #[OA\Put(
        path: '/servicios/{id}',
        summary: 'Actualizar servicio',
        description: 'Actualiza los datos de un servicio existente',
        operationId: 'updateServicio',
        tags: ['Servicios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'ID del servicio a actualizar',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                properties: [
                    new OA\Property(property: 'nombre', type: 'string', example: 'Corte Actualizado'),
                    new OA\Property(property: 'precio', type: 'number', example: 30000),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Servicio actualizado exitosamente'),
            new OA\Response(response: 404, description: 'Servicio no encontrado'),
        ]
    )]
    public function update(Request $request, $id)
    {
        $servicio = Servicio::find($id);

        if (!$servicio) {
            return response()->json([
                'success' => false,
                'message' => 'Servicio no encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'nombre' => 'sometimes|string|max:255',
            'precio' => 'sometimes|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors(),
            ], 422);
        }

        $servicio->update($request->only(['nombre', 'precio']));

        return response()->json([
            'success' => true,
            'message' => 'Servicio actualizado exitosamente',
            'data' => $servicio,
        ], 200);
    }

    #[OA\Delete(
        path: '/servicios/{id}',
        summary: 'Eliminar servicio',
        description: 'Elimina un servicio del catálogo',
        operationId: 'deleteServicio',
        tags: ['Servicios'],
        parameters: [
            new OA\Parameter(
                name: 'id',
                in: 'path',
                description: 'ID del servicio a eliminar',
                required: true,
                schema: new OA\Schema(type: 'integer', example: 1)
            ),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Servicio eliminado exitosamente'),
            new OA\Response(response: 404, description: 'Servicio no encontrado'),
        ]
    )]
    public function destroy($id)
    {
        $servicio = Servicio::find($id);

        if (!$servicio) {
            return response()->json([
                'success' => false,
                'message' => 'Servicio no encontrado',
            ], 404);
        }

        $servicio->delete();

        return response()->json([
            'success' => true,
            'message' => 'Servicio eliminado exitosamente',
        ], 200);
    }
}