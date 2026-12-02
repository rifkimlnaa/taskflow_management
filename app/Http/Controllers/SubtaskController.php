<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Models\Subtask;
use App\Models\Task;
use Illuminate\Http\Request;
class SubtaskController extends Controller
{
    public function store(Request $r, Task $task) { $v=$r->validate(['title'=>'required|string|max:255']); $s=$task->subtasks()->create($v); Activity::create(['type'=>'subtask_created','description'=>'Subtask ditambahkan: '.$s->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); return back()->with('success','Subtask ditambahkan.'); }
    public function update(Request $r, Subtask $subtask) { $v=$r->validate(['title'=>'sometimes|required|string|max:255','completed'=>'sometimes|boolean']); $subtask->update($v); $task=$subtask->task; $type=isset($v['completed'])?($v['completed']?'subtask_completed':'subtask_reopened'):'subtask_updated'; Activity::create(['type'=>$type,'description'=>((($v['completed'] ?? false) === true) ? 'Subtask selesai: ' : 'Subtask diperbarui: ').$subtask->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); return back()->with('success','Subtask diperbarui.'); }
    public function destroy(Subtask $subtask) { $task=$subtask->task; Activity::create(['type'=>'subtask_deleted','description'=>'Subtask dihapus: '.$subtask->title,'task_id'=>$task->id,'project_id'=>$task->project_id]); $subtask->delete(); return back()->with('success','Subtask dihapus.'); }
}
