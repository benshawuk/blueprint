<?php

/*
 * Queue Model
 * Manages email, SMS and job queues in the database
 */

namespace App\Models;

use App\Core\Model;

class Queue extends Model {

    // *** Email Queue Methods ***

    /**
     * Add email to the queue
     */
    public function addMail($emailTo, $subject, $body, $attachment = "", $fileName = "") {

        $this->query("INSERT INTO _emails (email_to, subject, body, attachment, attachment_filename)
                       VALUES (:email_to, :subject, :body, :attachment, :attachment_filename)");
        $this->bind(':email_to', $emailTo);
        $this->bind(':subject', $subject);
        $this->bind(':body', $body);
        $this->bind(':attachment', $attachment);
        $this->bind(':attachment_filename', $fileName);
        $this->execute();
    }

    /**
     * Reset stale email processing
     * Resets emails stuck in processing state for more than 5 minutes
     */
    public function resetStaleEmailProcessing() {

        $this->query("UPDATE _emails SET processing = 0
                       WHERE processing = 1
                       AND modified < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $this->execute();
    }

    /**
     * Get pending emails from queue
     */
    public function getEmails($limit = 50) {

        $this->query("SELECT * FROM _emails
                       WHERE success = 0
                       AND send_attempts < 4
                       AND processing = 0
                       ORDER BY id ASC
                       LIMIT :limit");
        $this->bind(':limit', (int) $limit);
        return $this->fetchAll();
    }

    /**
     * Mark email as successfully sent
     */
    public function setEmailSuccess($id, $attempts) {

        $this->query("UPDATE _emails SET success = 1, send_attempts = :attempts, processing = 0
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':attempts', $attempts);
        $this->execute();
    }

    /**
     * Mark email as failed
     */
    public function setEmailFailure($id, $attempts, $error) {

        $this->query("UPDATE _emails SET send_attempts = :attempts, last_error = :last_error, processing = 0
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':attempts', $attempts);
        $this->bind(':last_error', $error);
        $this->execute();
    }

    /**
     * Set email as currently processing
     */
    public function setProcessingEmail($id) {

        $this->query("UPDATE _emails SET processing = 1 WHERE id = :id");
        $this->bind(':id', $id);
        $this->execute();
    }


    // *** SMS Queue Methods ***

    /**
     * Add SMS to the queue
     */
    public function addSms($smsTo, $body) {

        $this->query("INSERT INTO _sms (sms_to, body) VALUES (:sms_to, :body)");
        $this->bind(':sms_to', $smsTo);
        $this->bind(':body', $body);
        $this->execute();
    }

    /**
     * Reset stale SMS processing
     * Resets SMS stuck in processing state for more than 5 minutes
     */
    public function resetStaleSmsProcessing() {

        $this->query("UPDATE _sms SET processing = 0
                       WHERE processing = 1
                       AND modified < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $this->execute();
    }

    /**
     * Get pending SMS from queue
     */
    public function getSMS($limit = 50) {

        $this->query("SELECT * FROM _sms
                       WHERE success = 0
                       AND send_attempts < 4
                       AND processing = 0
                       ORDER BY id ASC
                       LIMIT :limit");
        $this->bind(':limit', (int) $limit);
        return $this->fetchAll();
    }

    /**
     * Mark SMS as successfully sent
     */
    public function setSmsSuccess($id, $attempts, $messageId) {

        $this->query("UPDATE _sms SET success = 1, send_attempts = :attempts, message_id = :message_id, processing = 0
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':attempts', $attempts);
        $this->bind(':message_id', $messageId);
        $this->execute();
    }

    /**
     * Mark SMS as failed
     */
    public function setSmsFailure($id, $attempts, $error) {

        $this->query("UPDATE _sms SET send_attempts = :attempts, last_error = :last_error, processing = 0
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':attempts', $attempts);
        $this->bind(':last_error', $error);
        $this->execute();
    }

    /**
     * Set SMS as currently processing
     */
    public function setProcessingSms($id) {

        $this->query("UPDATE _sms SET processing = 1 WHERE id = :id");
        $this->bind(':id', $id);
        $this->execute();
    }


    // *** Job Queue Methods ***

    /**
     * Add a job to the queue
     */
    public function addJob($type, $payload, $maxAttempts = 3) {

        $this->query("INSERT INTO _jobs (type, payload, max_attempts)
                       VALUES (:type, :payload, :max_attempts)");
        $this->bind(':type', $type);
        $this->bind(':payload', $payload);
        $this->bind(':max_attempts', $maxAttempts);
        $this->execute();
    }

    /**
     * Get pending jobs from queue
     */
    public function getPendingJobs($limit = 50) {

        $this->query("SELECT * FROM _jobs
                       WHERE status = 'pending'
                       AND attempts < max_attempts
                       ORDER BY created_at ASC
                       LIMIT :limit");
        $this->bind(':limit', (int) $limit);
        return $this->fetchAll();
    }

    /**
     * Set job as currently processing
     */
    public function setJobProcessing($id) {

        $this->query("UPDATE _jobs SET status = 'processing' WHERE id = :id");
        $this->bind(':id', $id);
        $this->execute();
    }

    /**
     * Mark job as successfully completed
     */
    public function setJobSuccess($id) {

        $this->query("UPDATE _jobs SET status = 'completed', completed_at = NOW() WHERE id = :id");
        $this->bind(':id', $id);
        $this->execute();
    }

    /**
     * Mark job as failed
     */
    public function setJobFailure($id, $error) {

        $this->query("UPDATE _jobs SET status = 'pending', attempts = attempts + 1, error = :error
                       WHERE id = :id");
        $this->bind(':id', $id);
        $this->bind(':error', $error);
        $this->execute();
    }

    /**
     * Reset stale job processing
     * Resets jobs stuck in processing state for more than 5 minutes
     */
    public function resetStaleJobProcessing() {

        $this->query("UPDATE _jobs SET status = 'pending'
                       WHERE status = 'processing'
                       AND modified < DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
        $this->execute();
    }

}
