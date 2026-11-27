<?php

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\User\Models\User;

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo 'Active mode: '.AuthenticationModeService::getActiveMode()."\n";

foreach (User::all() as $u) {
    echo "ID: {$u->id} | Name: {$u->name} | Phone: {$u->phone} | Email: {$u->email} | Pass: ".($u->password ? 'YES' : 'NULL')." | Status: {$u->status}\n";
}
