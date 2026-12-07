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
        <h1>Daftar Tugas</h1>

        <nav class="task-filters" aria-label="Filter status tugas">
            @foreach (['all' => 'Semua', 'pending' => 'Belum selesai', 'completed' => 'Selesai'] as $value => $label)
                <a
                    href="{{ route('tasks.index', $value === 'all' ? [] : ['status' => $value]) }}"
                    aria-current="{{ $status === $value ? 'page' : 'false' }}"
                >{{ $label }}</a>
            @endforeach
        </nav>

        <ul class="task-list" aria-label="Daftar tugas">
            @forelse ($tasks as $task)
                <li class="task">
                    <span class="task-title">{{ $task->title }}</span>
                    <span @class(['status', 'status-completed' => $task->is_completed])>
                        {{ $task->is_completed ? 'Selesai' : 'Belum selesai' }}
                    </span>
                </li>
            @empty
                <li class="empty-state">
                    {{ $status === 'all' ? 'Belum ada tugas.' : 'Tidak ada tugas dengan status ini.' }}
                </li>
            @endforelse
        </ul>
    </main>
</body>
</html>
