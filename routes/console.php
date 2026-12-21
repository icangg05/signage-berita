<?php

use Illuminate\Support\Facades\Schedule;

/*
 * Dicek tiap menit; berita:sinkron sendiri yang memutuskan kapan menarik menurut interval di panel admin.
 */
Schedule::command('berita:sinkron')->everyMinute()->withoutOverlapping(15);
