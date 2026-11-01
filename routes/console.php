<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('headscale:expiry-digest')->dailyAt('08:00');
