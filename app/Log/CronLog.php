<?php

namespace App\Log;

use Opcodes\LogViewer\Logs\Log;

class CronLog extends Log
{
    public static string $name = 'Cron';
    public static string $regex = '/^(?<datetime>\S+[\s\d:]+) (?<hostname>\S+) (?<type>.*)\[(?<pid>\d+)\]: ?(\((?<user>\S+)\))? (?<message>.*)/';

    public function fillMatches(array $matches = []): void
    {
        // The parent class already handles the "datetime", "level" and "message" matches. But you're free to assign them yourself.
        // If you added custom regex named groups, you'll have to assign them to the `$this->context` array below.
        parent::fillMatches($matches);
        $this->context = [
            'hostname' => $matches['hostname'],
            'type' => $matches['type'],
            'user' => $matches['user'],
            'pid' => $matches['pid'],
        ];
    }
}
