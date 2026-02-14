<?php

/*
 * Email class - abstraction of PHPMailer with queue in DB option (as default)
 *
 * Configure your SMTP provider via environment config constants:
 * SMTP_HOST, SMTP_USER, SMTP_PASS, SMTP_PORT, SMTP_FROM, SMTP_NOREPLY, SMTP_SENDER
 *
 * Usage:  $email = new Email($emailTo, $subject, $body);
 */

// Set current namespace (matches folder structure)
namespace App\Core;

// Load PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;


class Email {

    // Declare the $mail property
    protected $mail;

    protected $SMTPDebug = "";

    protected $ShortError = "";

    public function __construct() {

		// Instantiate PHPMailer object
        $this->mail = new PHPMailer(true);
    }


    private function emailConfigure($emailTo, $subject, $body, $attachment="", $fileName="") {

        // Load SMTP config values from environment
        $this->mail->SMTPDebug = (defined('ENV_NAME') && ENV_NAME === 'dev') ? SMTP::DEBUG_SERVER : SMTP::DEBUG_OFF;
	    $this->mail->isSMTP();                                      // Send using SMTP
	    $this->mail->Host       = SMTP_HOST;                        // Set the SMTP server to send through
	    $this->mail->SMTPAuth   = true;                             // Enable SMTP authentication
	    $this->mail->Username   = SMTP_USER;                        // SMTP username
	    $this->mail->Password   = SMTP_PASS;                        // SMTP password
	    $this->mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;   // Enable TLS encryption; `PHPMailer::ENCRYPTION_SMTPS` encouraged
        $this->mail->Port       = SMTP_PORT;                        // TCP port to connect to, use 465 for `PHPMailer::ENCRYPTION_SMTPS` above

	    // Recipients
	    $this->mail->setFrom(SMTP_FROM, SMTP_SENDER);				// From address
	    $this->mail->addAddress($emailTo);                          // Add a recipient
	    $this->mail->addReplyTo(SMTP_NOREPLY, SMTP_FROM);  		    // Reply to address

	    // Content
	    $this->mail->isHTML(true);                                  // Set Email format to HTML
	    $this->mail->Subject = $subject;				            // Subject
	    $this->mail->Body = $body;	                                // Mail body
	    $this->mail->AltBody = $this->mail->Body;			        // HTML alt

        // Attachment functions
        if($attachment !== "" && $attachment !== NULL) {
            $this->mail->AddStringAttachment($attachment, $fileName);
        }

        // "Closure" to capture the Debug output for more verbose error logging
        $this->mail->Debugoutput = function($str, $level) {
            $this->SMTPDebug .= $str;
        };
    }

    public function sendNow($emailTo, $subject, $body, $attachment="", $fileName="") {

        // Get configuration from environment, passing in parameters
        $this->emailConfigure($emailTo, $subject, $body, $attachment, $fileName);

        // Try and send Email
        try {
	    $this->mail->send();
        return "success";

        // Or log error
        } catch (Exception $e) {

            // Write full error to SMTP log file (skip if no debug content)
            if ($this->SMTPDebug !== '') {
                logger($this->SMTPDebug, SMTP_LOG);
            }

            // Return short error (without HTML tags or whitespace)
            $this->ShortError = trim(strip_tags($e->errorMessage()));
            return $this->ShortError;
        }
    }


    public function sendQ($emailTo, $subject, $body, $attachment="", $fileName="") {

        // ** Write to _email 'queue' table in DB, for processing later **

        // Call 'Queue' model
        $queue = new \App\Models\Queue();

        // Insert row to _email queue table
        $queue->addMail($emailTo, $subject, $body, $attachment, $fileName);

    }


    public function send($emailTo, $subject, $body, $attachment="", $fileName="") {

        // Send to Email queue, then trigger the queue worker in a new process
        $this->sendQ($emailTo, $subject, $body, $attachment, $fileName);

        // Trigger queue worker script in new process
        script("Queue");
    }


}
