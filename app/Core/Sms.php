<?php

/*
 * SMS class - with queue in DB option (as default)
 *
 * To swap SMS provider:
 * 1. Update SMS_API_URL in your environment config
 * 2. Modify providerApi() to match your provider's API format
 * 3. Update processSMS() in app/Scripts/Queue.php to parse your provider's response format
 *
 * Usage:  $sms = new Sms(); $sms->send("447881******", "message body goes here");
 */

// Set current namespace (matches folder structure)
namespace App\Core;


class Sms {

    // Get credentials from environment config
    private $smsUser = SMS_USER;
    private $smsPass = SMS_PASS;
    private $smsFrom = SMS_FROM;


    public function sendNow($smsTo, $body) {

        // *** SMS 'Send Now' method ***

        // Use SMS provider API (change below method according to provider)
        return $this->providerApi($smsTo, $body);
    }


    public function sendQ($smsTo, $body) {

        // ** Write to _sms 'queue' table in DB, for processing later **

        // Call 'Queue' model
        $queue = new \App\Models\Queue();

        // Insert row to _sms queue table
        $queue->addSms($smsTo, $body);

    }

    public function send($smsTo, $body) {

        // Send to SMS queue, then trigger the queue worker in a new process
        $this->sendQ($smsTo, $body);

        // Trigger queue worker script in new process
        script("Queue");
    }


    private function providerApi($smsTo, $body) {

        // SMS provider API - replace with your provider's endpoint
        // Default: TextMarketer API format
        // Note: credentials in URL is a provider API requirement
        $apiUrl = defined('SMS_API_URL') ? SMS_API_URL : '';
        $URL = $apiUrl . "?username=" . urlencode($this->smsUser) . "&password=" . urlencode($this->smsPass) . "&option=xml";
        $URL .= "&to=" . urlencode($smsTo) . "&message=" . urlencode($body) . '&orig=' . urlencode($this->smsFrom);

        // Attempt to open connection with error handling
        $fp = @fopen($URL, 'r');

        if ($fp === false) {
            // Return error XML format to match API response format
            return '<?xml version="1.0"?><response status="failed"><reason>Network error: Unable to connect to SMS provider</reason></response>';
        }

        $response = fread($fp, 1024);
        fclose($fp);

        return $response;
    }


}
