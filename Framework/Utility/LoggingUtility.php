<?php

namespace Framework\Utility;

use DateTime;
use Framework\Constants\LogTypes;

class LoggingUtility
{
    private static function writeLogToFile(Log $log)
    {
        if (!is_dir(PATH_ROOT . "/Logs"))
            mkdir(PATH_ROOT . "/Logs");

        file_put_contents(PATH_ROOT . "/Logs/Log.txt", $log->GetPrintString(), FILE_APPEND);
    }

    public static function Debug(string $_log)
    {
        $log = new Log(LogTypes::Debug, $_log);
        LoggingUtility::writeLogToFile($log);
    }

    public static function Warn(string $_log)
    {
        $log = new Log(LogTypes::Warning, $_log);
        LoggingUtility::writeLogToFile($log);
    }

    public static function Error(string $_log)
    {
        $log = new Log(LogTypes::Error, $_log);
        LoggingUtility::writeLogToFile($log);
    }
}


class Log
{
    private LogTypes $type;
    private string $log;
    private string $datetime;

    public function __construct(LogTypes $_type, string $_log)
    {
        $this->type = $_type;
        $this->log = $_log;

        $date = new DateTime();
        $_datetime = $date->format('Y-m-d-H-i-s');
        $this->datetime = $_datetime;
    }

    public function GetPrintString(): string
    {
        return "[{$this->getLogType()}][{$this->datetime}] {$this->log} \n";
    }

    private function getLogType(): string
    {
        switch ($this->type) {
            case LogTypes::Warning:
                return "WARN";
            case LogTypes::Error:
                return "ERROR";
            default:
                return "DEBUG";
        }
    }
}
