<?php
namespace App\Http\Controllers;
use App\Models\Activity;
use App\Models\Project;
use Illuminate\Http\Request;
use Inertia\Inertia;
class ProjectController extends Controller
{
    public function index() { return Inertia::render('Projects', ['projects'=>Project::withCount('tasks')->withCount(['tasks as completed_tasks_count'=>fn($q)=>$q->where('status','completed')])->latest()->get()]); }
    public function store(Request $r) { $v=$r->validate(['name'=>'required|string|max:255','description'=>'nullable|string','color'=>'nullable|string|max:20','status'=>'required|in:active,completed','start_date'=>'nullable|date','due_date'=>'nullable|date']); $p=Project::create($v); Activity::create(['type'=>'project_created','description'=>'Proyek dibuat: '.$p->name,'project_id'=>$p->id]); return back()->with('success','Proyek berhasil dibuat.'); }
    public function show(Project $project) { return Inertia::render('ProjectShow',['project'=>$project->load(['tasks.subtasks'])]); }
    public function update(Request $r, Project $project) { $v=$r->validate(['name'=>'required|string|max:255','description'=>'nullable|string','color'=>'nullable|string|max:20','status'=>'required|in:active,completed','start_date'=>'nullable|date','due_date'=>'nullable|date']); $project->update($v); Activity::create(['type'=>'project_updated','description'=>'Proyek diperbarui: '.$project->name,'project_id'=>$project->id]); return back()->with('success','Proyek diperbarui.'); }
    public function destroy(Project $project) { Activity::create(['type'=>'project_deleted','description'=>'Proyek dihapus: '.$project->name]); $project->delete(); return redirect()->route('projects.index')->with('success','Proyek dihapus.'); }
}
