<?php

/*
 * <logger> - Write to a log file
 * Usage: logger("Error or message to be logged", "logfile-name.txt (optional)", <source (optional $msg modifier)>)
 */


function logger($msg, $logfile="general-log.txt", $source="") {
    
    // Log file path
    $logfile = LOGPATH . $logfile;

    // Json encode msg value to capture objects and arrays (as well as strings)
    $msg = json_encode($msg, JSON_PRETTY_PRINT);

    // Log message header
    $msg = date('d-m-Y H:i:s') . " -\n" . $msg . "\n\n";

    // Script catch
    if($source == "script") {
        $msg = ""; $msg = date('d-m-Y H:i:s') . " -\n";
    }

    // Write to file
    file_put_contents($logfile, $msg, FILE_APPEND);
}