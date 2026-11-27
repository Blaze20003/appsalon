<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use OpenApi\Attributes as OA;

class AuthApiController extends Controller
{
    #[OA\Post(
        path: '/login',
        summary: 'Iniciar sesión y obtener token Sanctum',
        description: 'Autentica un usuario de AppSalon con email y password y devuelve un Bearer token',
        operationId: 'apiLogin',
        tags: ['Autenticación'],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['email', 'password'],
                properties: [
                    new OA\Property(property: 'email', type: 'string', format: 'email', example: 'correo@appsalon.com'),
                    new OA\Property(property: 'password', type: 'string', format: 'password', example: '123456'),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 200, description: 'Inicio de sesión exitoso y token generado'),
            new OA\Response(response: 401, description: 'Credenciales inválidas'),
            new OA\Response(response: 422, description: 'Errores de validación'),
        ]
    )]
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Errores de validación',
                'errors' => $validator->errors(),
            ], 422);
        }

        $usuario = Usuario::where('email', $request->email)->first();

        if (!$usuario) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas',
            ], 401);
        }

        $passwordValida = false;
        $storedPassword = (string) $usuario->password;

        if (str_starts_with($storedPassword, '$2y$') || str_starts_with($storedPassword, '$2a$') || str_starts_with($storedPassword, '$argon2')) {
            $passwordValida = Hash::check($request->password, $storedPassword);
        } else {
            $passwordValida = hash_equals($storedPassword, (string) $request->password);
            if ($passwordValida) {
                $usuario->password = Hash::make($request->password);
                $usuario->save();
            }
        }

        if (!$passwordValida) {
            return response()->json([
                'success' => false,
                'message' => 'Credenciales incorrectas',
            ], 401);
        }

        $token = $usuario->createToken('appsalon-api-token')->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Autenticación exitosa',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $usuario->id,
                'nombre' => $usuario->nombre,
                'apellido' => $usuario->apellido,
                'email' => $usuario->email,
                'admin' => $usuario->admin,
            ],
        ], 200);
    }

    #[OA\Post(
        path: '/logout',
        summary: 'Cerrar sesión y revocar token actual',
        description: 'Elimina el token Sanctum con el que se realizó la petición',
        operationId: 'apiLogout',
        tags: ['Autenticación'],
        security: [['bearerAuth' => []]],
        responses: [
            new OA\Response(response: 200, description: 'Sesión cerrada y token revocado'),
            new OA\Response(response: 401, description: 'No autenticado'),
        ]
    )]
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Token revocado correctamente',
        ], 200);
    }
}