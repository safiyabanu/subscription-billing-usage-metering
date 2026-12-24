<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class MerchantApiAuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $merchant = Merchant::where(
            'email',
            $credentials['email']
        )->first();

        if (
            !$merchant ||
            !Hash::check($credentials['password'], $merchant->password)
        ) {
            return response()->json([
                'message' => 'Invalid merchant credentials.',
            ], 401);
        }

        if ($merchant->status !== 'active') {
            return response()->json([
                'message' => 'Merchant account is inactive.',
            ], 403);
        }

        $token = $merchant->createToken('merchant-api')->plainTextToken;

        return response()->json([
            'message' => 'Merchant login successful.',
            'token' => $token,
            'merchant' => [
                'id' => $merchant->id,
                'name' => $merchant->name,
                'email' => $merchant->email,
            ],
        ]);
    }
}