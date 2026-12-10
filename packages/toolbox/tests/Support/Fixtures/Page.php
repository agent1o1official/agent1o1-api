<?php

namespace Agent1o1\Toolbox\Tests\Support\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $site_id
 */
class Page extends Model
{
    public $timestamps = false;

    protected $guarded = [];
}
