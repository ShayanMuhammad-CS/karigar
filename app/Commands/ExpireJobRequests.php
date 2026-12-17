<?php

namespace App\Commands;

use App\Models\JobRequestModel;
use App\Models\QuotationModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class ExpireJobRequests extends BaseCommand
{
    protected $group       = 'Karigar';
    protected $name        = 'jobs:expire';
    protected $description = 'Expire open job requests and pending quotations whose 7-day window has passed.';

    public function run(array $params)
    {
        $expiredJobs       = (new JobRequestModel())->expireOverdueRequests();
        $expiredQuotations = (new QuotationModel())->expireOverdueQuotations();

        CLI::write("Expired {$expiredJobs} overdue job request(s) and {$expiredQuotations} overdue quotation(s).", 'green');
    }
}
