<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Project extends Model
{
    protected $fillable = ['name','description','color','status','start_date','due_date'];
    public function tasks() { return $this->hasMany(Task::class); }
}
