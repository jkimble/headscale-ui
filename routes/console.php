<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('headscale:expiry-digest')->dailyAt(config('headscale.digest.time'));
Schedule::command('headscale-ui:backup')->weekly();
