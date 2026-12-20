<?php

namespace App\Http\Controllers\Api\Master;

use App\Exceptions\EmployeeImportException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Master\ImportEmployeesRequest;
use App\Services\EmployeeImportService;
use Illuminate\Http\JsonResponse;

class EmployeeImportController extends Controller
{
    public function __invoke(ImportEmployeesRequest $request, EmployeeImportService $import): JsonResponse
    {
        try {
            $created = $import->import($request->validated('rows'));
        } catch (EmployeeImportException $exception) {
            return response()->json([
                'message' => 'Impor dibatalkan.',
                'errors' => ['rows' => $exception->issues],
            ], 422);
        }

        return response()->json([
            'created' => $created,
            'message' => "{$created} karyawan berhasil diimpor.",
        ], 201);
    }
}
