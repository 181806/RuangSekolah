<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('ruangsekolah:escalate')->hourly();
