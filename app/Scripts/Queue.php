<?php

/*
 * Queue Worker Script
 * Processes email, SMS and job queues
 * Run via CLI: php app/Scripts/Queue.php
 */

// Bootstrap the framework
require_once dirname(__DIR__) . '/bootstrap.php';

use App\Core\ScriptLock;
use App\Core\Email;
use App\Core\Sms;
use App\Models\Queue;

// Prevent concurrent execution
$lock = new ScriptLock('queue_worker', 'Queue Worker');

// Instantiate the Queue model
$queue = new Queue();


// *** Reset stale processing records ***
$queue->resetStaleEmailProcessing();
$queue->resetStaleSmsProcessing();
$queue->resetStaleJobProcessing();


// *** Process Emails ***
processEmails($queue);

// *** Process SMS ***
processSMS($queue);

// *** Process Jobs ***
processJobs($queue);


/**
 * Process pending emails from the queue in batches
 */
function processEmails($queue) {

    $emailSender = new Email();

    while ($emails = $queue->getEmails()) {

        if (empty($emails)) {
            break;
        }

        foreach ($emails as $email) {

            // Mark as processing
            $queue->setProcessingEmail($email->id);

            $attempts = $email->send_attempts + 1;

            // Attempt to send
            $result = $emailSender->sendNow(
                $email->email_to,
                $email->subject,
                $email->body,
                $email->attachment ?? "",
                $email->attachment_filename ?? ""
            );

            if ($result === "success") {
                $queue->setEmailSuccess($email->id, $attempts);
                echo "Email #{$email->id} sent successfully\n";
            } else {
                $queue->setEmailFailure($email->id, $attempts, $result);
                echo "Email #{$email->id} failed (attempt {$attempts}): {$result}\n";
            }
        }
    }
}


/**
 * Process pending SMS from the queue in batches
 */
function processSMS($queue) {

    $smsSender = new Sms();

    while ($messages = $queue->getSMS()) {

        if (empty($messages)) {
            break;
        }

        foreach ($messages as $sms) {

            // Mark as processing
            $queue->setProcessingSms($sms->id);

            $attempts = $sms->send_attempts + 1;

            // Attempt to send
            $result = $smsSender->sendNow($sms->sms_to, $sms->body);

            // Parse XML response to check status
            $xml = @simplexml_load_string($result);

            if ($xml && (string) $xml['status'] === 'success') {
                $messageId = isset($xml->message_id) ? (string) $xml->message_id : '';
                $queue->setSmsSuccess($sms->id, $attempts, $messageId);
                echo "SMS #{$sms->id} sent successfully\n";
            } else {
                $error = $xml ? (string) ($xml->reason ?? 'Unknown error') : 'Failed to parse response';
                $queue->setSmsFailure($sms->id, $attempts, $error);
                echo "SMS #{$sms->id} failed (attempt {$attempts}): {$error}\n";
            }
        }
    }
}


/**
 * Process pending jobs from the queue in batches
 */
function processJobs($queue) {

    while ($jobs = $queue->getPendingJobs()) {

        if (empty($jobs)) {
            break;
        }

        foreach ($jobs as $job) {

            // Mark as processing
            $queue->setJobProcessing($job->id);

            try {
                // Decode payload
                $payload = json_decode($job->payload, true);

                // Execute job based on type
                // Extend this switch statement with your own job types
                switch ($job->type) {
                    default:
                        throw new \Exception("Unknown job type: {$job->type}");
                }

                $queue->setJobSuccess($job->id);
                echo "Job #{$job->id} ({$job->type}) completed successfully\n";

            } catch (\Exception $e) {
                $queue->setJobFailure($job->id, $e->getMessage());
                echo "Job #{$job->id} ({$job->type}) failed: {$e->getMessage()}\n";
            }
        }
    }
}
