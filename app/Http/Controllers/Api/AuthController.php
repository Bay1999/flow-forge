<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'tenant_name' => 'required|string|max:255',
            'tenant_address' => 'required|string|max:255',
            'tenant_phone' => 'required|string|min:11|max:15|regex:/^[0-9]+$/|unique:tenants,phone',
            'tenant_email' => 'required|string|email|max:255|unique:tenants,email',

            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $auth = $this->authService->registerUser($request->all());

        $data = Arr::except($auth, ['code']);

        return response()->json($data, $auth['code']);
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|string|email',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json($validator->errors(), 422);
        }

        $auth = $this->authService->attemptLogin($request->all());

        $data = Arr::except($auth, ['code']);

        return response()->json($data, $auth['code']);
    }

    public function me()
    {
        $auth = $this->authService->me();
        
        $data = Arr::except($auth, ['code']);

        return response()->json($data, $auth['code']);
    }
}
