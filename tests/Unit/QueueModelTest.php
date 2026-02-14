<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Queue;

/**
 * Queue Model Unit Tests
 * Tests batch-limited query methods for emails, SMS and jobs
 *
 * @covers \App\Models\Queue
 */
class QueueModelTest extends TestCase
{
    private Queue $queue;

    protected function setUp(): void
    {
        parent::setUp();

        // Ensure queue tables exist
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `_emails` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `email_to` varchar(255) NOT NULL,
              `subject` varchar(255) NOT NULL,
              `body` text NOT NULL,
              `attachment` varchar(255) DEFAULT '',
              `file_name` varchar(255) DEFAULT '',
              `success` tinyint(1) NOT NULL DEFAULT 0,
              `send_attempts` int(11) NOT NULL DEFAULT 0,
              `processing` tinyint(1) NOT NULL DEFAULT 0,
              `error` text DEFAULT NULL,
              `created` datetime NOT NULL DEFAULT current_timestamp(),
              `modified` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->execute();

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `_sms` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `sms_to` varchar(20) NOT NULL,
              `body` text NOT NULL,
              `success` tinyint(1) NOT NULL DEFAULT 0,
              `send_attempts` int(11) NOT NULL DEFAULT 0,
              `processing` tinyint(1) NOT NULL DEFAULT 0,
              `message_id` varchar(255) DEFAULT NULL,
              `error` text DEFAULT NULL,
              `created` datetime NOT NULL DEFAULT current_timestamp(),
              `modified` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->execute();

        $this->db->query("
            CREATE TABLE IF NOT EXISTS `_jobs` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `type` varchar(100) NOT NULL,
              `payload` text NOT NULL,
              `status` varchar(20) NOT NULL DEFAULT 'pending',
              `attempts` int(11) NOT NULL DEFAULT 0,
              `max_attempts` int(11) NOT NULL DEFAULT 3,
              `error` text DEFAULT NULL,
              `created_at` datetime NOT NULL DEFAULT current_timestamp(),
              `completed_at` datetime DEFAULT NULL,
              `modified` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        $this->db->execute();

        // Clean tables before each test
        $this->db->query("DELETE FROM _emails WHERE email_to LIKE '%@queuetest.test'");
        $this->db->execute();

        $this->db->query("DELETE FROM _sms WHERE sms_to LIKE '555000%'");
        $this->db->execute();

        $this->db->query("DELETE FROM _jobs WHERE type = 'queue_test_job'");
        $this->db->execute();

        $this->queue = new Queue();
    }

    protected function tearDown(): void
    {
        // Clean up test records
        $this->db->query("DELETE FROM _emails WHERE email_to LIKE '%@queuetest.test'");
        $this->db->execute();

        $this->db->query("DELETE FROM _sms WHERE sms_to LIKE '555000%'");
        $this->db->execute();

        $this->db->query("DELETE FROM _jobs WHERE type = 'queue_test_job'");
        $this->db->execute();

        parent::tearDown();
    }

    /**
     * Insert pending email test records
     */
    private function insertPendingEmails(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->db->query("INSERT INTO _emails (email_to, subject, body, success, send_attempts, processing)
                               VALUES (:email_to, :subject, :body, 0, 0, 0)");
            $this->db->bind(':email_to', "user{$i}@queuetest.test");
            $this->db->bind(':subject', "Test Subject {$i}");
            $this->db->bind(':body', "Test Body {$i}");
            $this->db->execute();
        }
    }

    /**
     * Insert pending SMS test records
     */
    private function insertPendingSms(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->db->query("INSERT INTO _sms (sms_to, body, success, send_attempts, processing)
                               VALUES (:sms_to, :body, 0, 0, 0)");
            $this->db->bind(':sms_to', '555000' . str_pad($i, 4, '0', STR_PAD_LEFT));
            $this->db->bind(':body', "Test SMS {$i}");
            $this->db->execute();
        }
    }

    /**
     * Insert pending job test records
     */
    private function insertPendingJobs(int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $this->db->query("INSERT INTO _jobs (type, payload, status, attempts, max_attempts)
                               VALUES (:type, :payload, 'pending', 0, 3)");
            $this->db->bind(':type', 'queue_test_job');
            $this->db->bind(':payload', json_encode(['index' => $i]));
            $this->db->execute();
        }
    }

    /**
     * Test getEmails respects the default limit of 50
     */
    public function testGetEmailsRespectsDefaultLimit(): void
    {
        $this->insertPendingEmails(100);

        $results = $this->queue->getEmails();

        $this->assertIsArray($results);
        $this->assertCount(50, $results, 'getEmails() with no args should return at most 50 records');
    }

    /**
     * Test getEmails respects a custom limit
     */
    public function testGetEmailsRespectsCustomLimit(): void
    {
        $this->insertPendingEmails(20);

        $results = $this->queue->getEmails(5);

        $this->assertIsArray($results);
        $this->assertCount(5, $results, 'getEmails(5) should return exactly 5 records');
    }

    /**
     * Test getSMS respects a custom limit
     */
    public function testGetSMSRespectsLimit(): void
    {
        $this->insertPendingSms(20);

        $results = $this->queue->getSMS(10);

        $this->assertIsArray($results);
        $this->assertCount(10, $results, 'getSMS(10) should return exactly 10 records');
    }

    /**
     * Test getPendingJobs respects a custom limit
     */
    public function testGetPendingJobsRespectsLimit(): void
    {
        $this->insertPendingJobs(20);

        $results = $this->queue->getPendingJobs(7);

        $this->assertIsArray($results);
        $this->assertCount(7, $results, 'getPendingJobs(7) should return exactly 7 records');
    }

    /**
     * Test getEmails returns empty array when no pending records exist
     */
    public function testGetEmailsReturnsEmptyWhenNoPending(): void
    {
        // No records inserted - table should have no pending test emails
        $results = $this->queue->getEmails();

        $this->assertIsArray($results);
        $this->assertEmpty($results, 'getEmails() should return empty array when no pending records exist');
    }
}
