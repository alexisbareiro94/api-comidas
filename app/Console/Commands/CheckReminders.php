<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\ReminderEngine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:check-reminders')]
#[Description('Scan and trigger intelligent, contextual reminders for all active users')]
class CheckReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ReminderEngine $reminderEngine)
    {
        $users = User::all();
        $this->info('Checking reminders for '.$users->count().' users...');

        $totalTriggered = 0;

        foreach ($users as $user) {
            $triggered = $reminderEngine->checkUser($user);
            $totalTriggered += count($triggered);
        }

        $this->info("Done! Triggered {$totalTriggered} contextual reminders.");
    }
}
