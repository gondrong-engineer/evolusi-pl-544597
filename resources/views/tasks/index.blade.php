<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar tugas</title>
    <link rel="stylesheet" href="{{ asset('tasks.css') }}">
</head>
<body>
    <main class="task-page">
        <h1>Daftar tugas</h1>

        <ul class="task-list" aria-label="Daftar tugas">
            @forelse ($tasks as $task)
                <li class="task">
                    <span class="task-title">{{ $task->title }}</span>
                    <span @class(['status', 'status-completed' => $task->is_completed])>
                        {{ $task->is_completed ? 'Selesai' : 'Belum selesai' }}
                    </span>
                </li>
            @empty
                <li class="empty-state">Belum ada tugas.</li>
            @endforelse
        </ul>
    </main>
</body>
</html>
