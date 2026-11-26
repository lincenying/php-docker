<?php
/* *
 * Log 			A logger class which creates logs when an exception is thrown.
 * @author		Author: Vivek Wicky Aswal. (https://twitter.com/#!/VivekWickyAswal)
 * @git 			https://github.com/wickyaswal/PHP-MySQL-PDO-Database-Class
 * @version      0.1a
 */
class Log
{
    # @string, Log directory name
    private string $path = LCY_ROOT . 'logs/';

    # @void, Default Constructor, Sets the timezone and path of the log files.
    public function __construct()
    {
        date_default_timezone_set('Asia/Shanghai');
    }

    /**
     *   @void
     *    Creates the log
     *
     *   @param string $message the message which is written into the log.
     *    @description:
     *     1. Checks if directory exists, if not, create one and call this method again.
     *     2. Checks if log already exists.
     *     3. If not, new log gets created. Log is written into the logs folder.
     *     4. Logname is current date(Year - Month - Day).
     *     5. If log exists, edit method called.
     *     6. Edit method modifies the current log.
     */
    public function write(string $message)
    {
        if (! is_dir($this->path) && ! mkdir($this->path, 0755, true) && ! is_dir($this->path)) {
            return;
        }
        $date = new DateTime();
        $log  = $this->path . $date->format('Y-m-d') . '.txt';
        $line = 'Time : ' . $date->format('H:i:s') . "\r\n" . $message . "\r\n\r\n";
        file_put_contents($log, $line, FILE_APPEND | LOCK_EX);
    }
}
