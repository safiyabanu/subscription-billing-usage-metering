<?php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Merchant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerApiAuthController extends Controller
{
    /**
     * Customer login
     */
    public function login(Request $request)
    {
        $validated = $request->validate([
            'merchant_email' => ['required', 'email'],
            'customer_email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // Find merchant
        $merchant = Merchant::where(
            'email',
            $validated['merchant_email']
        )->first();

        if (!$merchant || $merchant->status !== 'active') {
            return response()->json([
                'message' => 'Invalid merchant details.',
            ], 401);
        }

        // Find customer under this merchant
        $customer = Customer::where(
            'merchant_id',
            $merchant->id
        )
        ->where('email', $validated['customer_email'])
        ->first();

        if (
            !$customer ||
            !Hash::check(
                $validated['password'],
                $customer->password
            )
        ) {
            return response()->json([
                'message' => 'Invalid customer credentials.',
            ], 401);
        }

        if ($customer->status !== 'active') {
            return response()->json([
                'message' => 'Customer account is inactive.',
            ], 403);
        }

        // Generate Sanctum token
        $token = $customer->createToken(
            'customer-api'
        )->plainTextToken;

        return response()->json([
            'message' => 'Customer login successful.',

            'token' => $token,

            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'merchant_id' => $customer->merchant_id,
            ],
        ]);
    }

    /**
     * Get authenticated customer details
     */
    public function profile(Request $request)
    {
        $customer = $request->user();

        if (!$customer instanceof Customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'email' => $customer->email,
                'merchant_id' => $customer->merchant_id,
            ],
        ]);
    }

    /**
     * Customer logout
     */
    public function logout(Request $request)
    {
        $customer = $request->user();

        if (!$customer instanceof Customer) {
            return response()->json([
                'message' => 'Customer authentication required.',
            ], 403);
        }

        // Revoke only the current access token
        $customer->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Customer logged out successfully.',
        ]);
    }
}
