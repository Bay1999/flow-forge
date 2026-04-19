<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Repositories\TenantRepository;
use App\Repositories\UserRepository;
use Exception;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log; // Penting untuk debugging

class AuthService {
    protected $tenantRepo;
    protected $userRepo;

    public function __construct(TenantRepository $tenantRepo, UserRepository $userRepo)
    {
        $this->tenantRepo = $tenantRepo;
        $this->userRepo = $userRepo;
    }

    public function registerUser(array $data)
    {
        DB::beginTransaction();
        try {
            $data['role'] = 'admin';
            $tenant = $this->tenantRepo->create($data);
            
            $data['tenant_id'] = $tenant->id;
            $user = $this->userRepo->create($data);

            $credentials = Arr::only($data, ["email", "password"]);
            $loginResponse = $this->attemptLogin($credentials);

            if (!$loginResponse['status']) {
                throw new ApiException("Gagal login otomatis setelah registrasi.", 500);
            }

            DB::commit();

            return [
                'status'  => true,
                'message' => 'Register success',
                'data'    => $loginResponse['data'],
                'code'    => 201,
            ];

        } catch (ApiException $ae) {
            DB::rollBack();
            Log::error("Register Error: " . $ae->getMessage() . " On File: " . $ae->getFile() . " On Line: " . $ae->getLine());
            return [
                'status'  => false,
                'message' => $ae->getMessage(),
                'code'    => $ae->getCode() ?: 400,
                'data'    => []
            ];
        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Register Error: " . $e->getMessage() . " On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan pada sistem saat register.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }

    public function attemptLogin(array $credentials)
    {
        try {            
            if (!$token = Auth::guard('api')->attempt($credentials)) {
                return [
                    'status'  => false,
                    'message' => 'Invalid email or password.',
                    'code'    => 401,
                    'data'    => []
                ];
            }

            $user = Auth::guard('api')->user();

            if ($user && $user->tenant && $user->tenant->is_active == 0) {
                Auth::guard('api')->logout();

                return [
                    'status'  => false,
                    'message' => 'Your tenant is not active.',
                    'code'    => 403,
                    'data'    => []
                ];
            }

            return [
                'status'  => true,
                'message' => 'Login Success',
                'code'    => 200,
                'data'    => [
                    'token'      => $token,
                    'token_type' => 'bearer',
                    'expires_in' => Auth::guard('api')->factory()->getTTL() * 60,
                    'user'       => Auth::guard('api')->user()
                ]
            ];
        } catch (Exception $e) {
            Log::error("Login Error: " . $e->getMessage() . " On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan sistem saat login.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }

    public function me()
    {
        try {
            $user = Auth::guard('api')->user();
            return [
                'status'  => true,
                'message' => 'User data retrieved successfully',
                'code'    => 200,
                'data'    => $user
            ];
        } catch (Exception $e) {
            Log::error("Me Error: " . $e->getMessage() . " On File: " . $e->getFile() . " On Line: " . $e->getLine());
            return [
                'status'  => false,
                'message' => 'Terjadi kesalahan sistem saat mengambil data user.',
                'code'    => 500,
                'data'    => []
            ];
        }
    }
}