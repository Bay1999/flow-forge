<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiException extends Exception
{
    /**
     * HTTP Status code.
     *
     * @var int
     */
    protected int $statusCode;

    /**
     * Data tambahan jika diperlukan (misal untuk list error validation).
     *
     * @var array|null
     */
    protected ?array $data;

    /**
     * Constructor.
     *
     * @param string $message
     * @param int $code
     * @param array|null $data
     */
    public function __construct(string $message = "Terjadi kesalahan pada sistem.", int $code = 400, ?array $data = null)
    {
        // Parameter kedua dari Exception bawaan PHP adalah $code
        parent::__construct($message, $code);
        $this->data = $data;
    }

    /**
     * Render the exception into an HTTP response.
     * Dapat digunakan jika belum tertangkap (catch) di Service.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function render(Request $request): JsonResponse
    {
        $response = [
            'status'  => 'error',
            'message' => $this->getMessage(),
        ];

        if ($this->data !== null) {
            $response['data'] = $this->data;
        }

        // Jika dipanggil render otomatis, gunakan $this->getCode() sebagai HTTP Status Code
        $statusCode = $this->getCode() ?: 400;
        return response()->json($response, $statusCode);
    }
}
