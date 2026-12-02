<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Activity extends Model
{
    protected $fillable = ['type','description','task_id','project_id'];
    public function task() { return $this->belongsTo(Task::class); }
    public function project() { return $this->belongsTo(Project::class); }
}
