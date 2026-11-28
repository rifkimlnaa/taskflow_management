
<?php

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', function () {
        $today = now()->startOfDay();
        $nextWeek = now()->addDays(7)->endOfDay();
        return Inertia::render('Dashboard', [
            'stats' => [
                'total' => Task::count(),

                'pending' => Task::where('status', 'pending')->count(),

                'in_progress' => Task::where('status', 'in_progress')->count(),

                'completed' => Task::where('status', 'completed')->count(),

                'overdue' => Task::whereDate('due_date', '<', $today)
                    ->where('status', '!=', 'completed')
                    ->count(),

                'due_soon' => Task::whereBetween('due_date', [$today, $nextWeek])
                    ->where('status', '!=', 'completed')
                    ->count(),
            ],

            'tasks' => Task::query()
                ->latest()
                ->get([
                    'id',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'due_date',
                    'created_at',
                ]),
        ]);
    })->name('dashboard');

    Route::get('/tasks', function () {
        return Inertia::render('Tasks', [
            'tasks' => Task::query()
                ->latest()
                ->get([
                    'id',
                    'title',
                    'description',
                    'status',
                    'priority',
                    'due_date',
                    'created_at',
                ]),
        ]);
    })->name('tasks.index');
    Route::post('/tasks', function (Request $request) {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'priority' => ['required', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        Task::create($validated);

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil ditambahkan.');
    })->name('tasks.store');
    Route::put('/tasks/{task}', function (Request $request, Task $task) {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'status' => ['required', 'in:pending,in_progress,completed'],
            'priority' => ['required', 'in:low,medium,high'],
            'due_date' => ['nullable', 'date'],
        ]);

        $task->update($validated);

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil diperbarui.');
    })->name('tasks.update');
    Route::delete('/tasks/{task}', function (Task $task) {
        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'Tugas berhasil dihapus.');
    })->name('tasks.destroy');
});

require __DIR__.'/settings.php';
