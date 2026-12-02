<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Models\Task;
use Illuminate\Http\Request;
use Inertia\Inertia;
class TaskController extends Controller
{
    private function data(Task $task): array { return $task->load(['project:id,name,color','subtasks'])->toArray(); }
    public function index() { return Inertia::render('Tasks', ['tasks'=>Task::with(['project:id,name,color','subtasks'])->latest()->get(), 'projects'=>\App\Models\Project::orderBy('name')->get(['id','name','color'])]); }
    public function store(Request $request) { $v=$request->validate(['project_id'=>'nullable|exists:projects,id','title'=>'required|string|max:255','description'=>'nullable|string','status'=>'required|in:pending,in_progress,completed','priority'=>'required|in:low,medium,high','due_date'=>'nullable|date']); $task=Task::create($v); Activity::create(['type'=>'task_created','description'=>'Tugas dibuat: '.$task->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); return back()->with('success','Tugas berhasil ditambahkan.'); }
    public function update(Request $request, Task $task) { $v=$request->validate(['project_id'=>'nullable|exists:projects,id','title'=>'required|string|max:255','description'=>'nullable|string','status'=>'required|in:pending,in_progress,completed','priority'=>'required|in:low,medium,high','due_date'=>'nullable|date']); $was=$task->status; $task->update($v); $type=($was!=='completed' && $task->status==='completed')?'task_completed':'task_updated'; Activity::create(['type'=>$type,'description'=>($type==='task_completed'?'Tugas diselesaikan: ':'Tugas diperbarui: ').$task->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); return back()->with('success','Tugas berhasil diperbarui.'); }
    public function destroy(Task $task) { Activity::create(['type'=>'task_deleted','description'=>'Tugas dihapus: '.$task->title,'project_id'=>$task->project_id]); $task->delete(); return back()->with('success','Tugas berhasil dihapus.'); }
    public function quickComplete(Task $task) { $task->update(['status'=>$task->status==='completed'?'pending':'completed']); Activity::create(['type'=>$task->status==='completed'?'task_completed':'task_updated','description'=>($task->status==='completed'?'Tugas diselesaikan: ':'Tugas dibuka kembali: ').$task->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); return back()->with('success','Status tugas diperbarui.'); }
}
