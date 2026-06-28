<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Core\User;
use App\Models\Wms\WmWarehouse;
use Illuminate\Http\Request;
use App\Support\PasswordCompat;

class ApiAuthController extends Controller
{
    public function verifyUser(Request $request)
    {
        $request->validate([
            'usernameOrEmail' => 'required|string',
        ]);

        $identifier = trim($request->input('usernameOrEmail'));

        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('name', $identifier)
            ->first();

        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }

        return response()->json([
            'userId' => $user->id,
            'username' => $user->name,
            'email' => $user->email,
        ]);
    }

    public function login(Request $request)
    {
        $request->validate([
            'userId' => 'required|integer',
            'password' => 'required|string',
        ]);

        $user = User::find($request->input('userId'));

        if (!$user) {
            $identifier = trim((string)$request->input('usernameOrEmail', ''));
            if ($identifier !== '') {
                $user = User::query()
                    ->where('email', $identifier)
                    ->orWhere('name', $identifier)
                    ->first();
            }
            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                    'debug_userId' => $request->input('userId'),
                    'debug_identifier' => $identifier,
                    'debug_inputs' => $request->all(),
                ], 404);
            }
        }

        $password = $request->input('password');
        $valid = PasswordCompat::verifyAndUpgrade($user, $password);

        if (!$valid) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('mobile')->plainTextToken;

        $warehouseId = $user->warehouse_id;
        $warehouseName = null;
        if ($warehouseId) {
            $warehouse = WmWarehouse::find($warehouseId);
            $warehouseName = $warehouse?->description;
        }

        return response()->json([
            'uuid' => $user->uuid,
            'token' => $token,
            'userName' => $user->name,
            'email' => $user->email,
            'warehouseId' => $warehouseId,
            'warehouseName' => $warehouseName,
        ]);
    }
}
