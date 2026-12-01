<?php

namespace Modules\Publishing\Models;

use Illuminate\Database\Eloquent\Model;

class FeedCommentLike extends Model
{
    protected $fillable = ['feed_comment_id', 'visitor'];
}
