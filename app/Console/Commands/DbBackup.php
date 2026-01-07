<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class DbBackup extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'db:backup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $fileName="backup_".now()->format('d-m-y').".sql";
        if (!config('app.app_version')){
            return Command::FAILURE;
        }

        $preFile= \App\Models\DbBackup::whereDate('created_at', now())->first();
        if(!$preFile) {
            $saveDb = new \App\Models\DbBackup();
            $saveDb->file_name = $fileName;
            $saveDb->app_version = config('app.app_version');
            $saveDb->save();

            $command = "mysqldump --user=" . env('DB_USERNAME') . ' --password=' . env('DB_PASSWORD')
                . ' --host=' . env('DB_HOST') . " " . env('DB_DATABASE') . ">" . storage_path() . "/app/backup/" . $fileName;
            exec($command);
        }else{
            return Command::FAILURE;
        }
    }
}
