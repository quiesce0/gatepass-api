<?php

namespace App\Http\Controllers\Api\Master;

use App\Http\Controllers\Controller;
use App\Services\AuthService;

class DepartmentController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}
}
