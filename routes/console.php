<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tempmail:prune')->daily()->withoutOverlapping();
