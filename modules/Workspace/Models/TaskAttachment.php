<?php

namespace Modules\Workspace\Models;

use Illuminate\Database\Eloquent\Model;

class TaskAttachment extends Model
{
    protected $fillable = ['task_id', 'user_id', 'path', 'name', 'size'];
}
