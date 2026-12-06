<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json(
            Task::query()->orderBy('id')->get(['id', 'title', 'is_completed'])
        );
    }
}
