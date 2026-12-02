<?php
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\SubtaskController;
use App\Http\Controllers\TaskController;
use App\Models\Activity;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
Route::inertia('/', 'Welcome')->name('home');
Route::middleware(['auth','verified'])->group(function () {
    Route::get('/dashboard', function () {
        $today=now()->startOfDay(); $nextWeek=now()->addDays(7)->endOfDay();
        $tasks=Task::with(['project:id,name,color','subtasks'])->latest()->get();
        $stats=['total'=>$tasks->count(),'pending'=>$tasks->where('status','pending')->count(),'in_progress'=>$tasks->where('status','in_progress')->count(),'completed'=>$tasks->where('status','completed')->count(),'overdue'=>$tasks->filter(fn($t)=>$t->due_date && $t->due_date<$today->toDateString() && $t->status!=='completed')->count(),'due_soon'=>$tasks->filter(fn($t)=>$t->due_date && $t->due_date>=$today->toDateString() && $t->due_date<=$nextWeek->toDateString() && $t->status!=='completed')->count()];
        $weeklyStart=now()->subDays(6)->startOfDay(); $weeklyActivity=collect(range(0,6))->map(function($offset) use($weeklyStart) { $day=$weeklyStart->copy()->addDays($offset); return ['label'=>$day->format('D'),'date'=>$day->toDateString(),'count'=>Task::where('status','completed')->whereDate('updated_at',$day)->count()]; });
        return Inertia::render('Dashboard',['stats'=>$stats,'tasks'=>$tasks,'priorityStats'=>['high'=>$tasks->where('priority','high')->where('status','!=','completed')->count(),'medium'=>$tasks->where('priority','medium')->where('status','!=','completed')->count(),'low'=>$tasks->where('priority','low')->where('status','!=','completed')->count()],'subtaskStats'=>['total'=>$tasks->sum(fn($t)=>$t->subtasks->count()),'completed'=>$tasks->sum(fn($t)=>$t->subtasks->where('completed',true)->count())],'subtaskTasks'=>$tasks->filter(fn($t)=>$t->subtasks->count()>0)->values(),'weeklyActivity'=>$weeklyActivity,'recentActivities'=>Activity::latest()->take(8)->get(),'projectOverview'=>Project::withCount('tasks')->withCount(['tasks as completed_tasks_count'=>fn($q)=>$q->where('status','completed')])->latest()->take(6)->get(),'upcomingTasks'=>$tasks->filter(fn($t)=>$t->status!=='completed' && $t->due_date && $t->due_date >= $today->toDateString())->sortBy('due_date')->take(6)->values()]);
    })->name('dashboard');
    Route::get('/calendar',function(){ return Inertia::render('Calendar',['tasks'=>Task::with('project:id,name,color')->get()]); })->name('calendar');
    Route::resource('tasks',TaskController::class)->only(['index','store','update','destroy']);
    Route::patch('/tasks/{task}/toggle-complete',[TaskController::class,'quickComplete'])->name('tasks.toggle-complete');
    Route::resource('projects',ProjectController::class)->only(['index','store','show','update','destroy']);
    Route::post('/tasks/{task}/subtasks',[SubtaskController::class,'store'])->name('subtasks.store');
    Route::patch('/subtasks/{subtask}',[SubtaskController::class,'update'])->name('subtasks.update');
    Route::delete('/subtasks/{subtask}',[SubtaskController::class,'destroy'])->name('subtasks.destroy');
});
require __DIR__.'/settings.php';
