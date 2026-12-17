<?php

namespace App\Commands;

use App\Models\JobRequestModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpireJobRequests extends BaseCommand
{
    protected $group       = 'Karigar';
    protected $name        = 'jobs:expire';
    protected $description = 'Expire open job requests whose 7-day window (expires_at) has passed.';

    public function run(array $params)
    {
        $model   = new JobRequestModel();
        $expired = $model->expireOverdueRequests();

        CLI::write("Expired {$expired} overdue job request(s).", 'green');
    }
}
