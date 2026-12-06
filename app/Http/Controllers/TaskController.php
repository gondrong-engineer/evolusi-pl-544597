<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $tasks = Task::query()->orderBy('id');

        if (in_array($status, ['pending', 'completed'], true)) {
            $tasks->where('is_completed', $status === 'completed');
        } else {
            $status = 'all';
        }

        return view('tasks.index', [
            'tasks' => $tasks->get(),
            'status' => $status,
        ]);
    }
}
