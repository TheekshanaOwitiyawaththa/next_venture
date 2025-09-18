<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Jobs\ProcessOrderJob;


class ImportOrdersCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:import {file}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import orders from a CSV file and process them via queue';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $file = $this->argument('file');

        if (!file_exists($file)) {
            $this->error("File not found: {$file}");
            return Command::FAILURE;
        }
    
        if (($handle = fopen($file, 'r')) !== false) {
            $header = fgetcsv($handle, 1000, ','); // first row = column names
    
            while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                $data = array_combine($header, $row);
    
                \App\Jobs\ProcessOrderJob::dispatch($data);
            }
            fclose($handle);
        }
    
        $this->info("Orders successfully queued for import from {$file}");
    
        return Command::SUCCESS;
    }
}
