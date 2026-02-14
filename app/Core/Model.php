<?php

/*
 * PDO Database Class (Core/base model)
 * Connects to database, creates prepared statements..
 * Binds values, returns rows and results
 */

 // Set current namespace (matches folder structure)
namespace App\Core;

// Use PHP built in PDO class (in root namespace)
use \PDO;
use \PDOException;

 class Model {

    // Get credentials from environment config
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $dbcharset = "utf8mb4";

    // DB Handler, statement, errors
    private $dbh;
    private $stmt;
    public $error; // Made public for error access after execute() failures


   // Constructor
   public function __construct() {

      // Create DB PDO Instance
      $this->createPdoInstance();
   }

   public function createPdoInstance() {

      // Set DSN
      $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=' . $this->dbcharset;

      // PDO Options
      $options = array(
         PDO::ATTR_PERSISTENT => true,
         PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
      );

      // Create PDO instance
      try {
         $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);

      } catch (PDOException $e) {
         $this->error = $e->getMessage();
         logger($this->error);

         // Throw generic exception (details already logged above)
         throw new \RuntimeException('Database connection failed');
      }
   }

   // Prepare statement with query
   public function query($sql) {
      $this->stmt = $this->dbh->prepare($sql);
   }

   // Bind values
   public function bind($param, $value, $type = null) {

      // Check for type
      if(is_null($type)) {
         switch(true) {

            case is_int($value):
               $type = PDO::PARAM_INT;
            break;

            case is_bool($value):
               $type = PDO::PARAM_BOOL;
            break;

            case is_null($value):
               $type = PDO::PARAM_NULL;
            break;

            default:
               $type = PDO::PARAM_STR;
         }
      }

      // Bind
      $this->stmt->bindValue($param, $value, $type);
   }

   // Execute the prepared statement
   public function execute() {
      try {
            $this->stmt->execute();
            return true;
      }
      catch (PDOException $e) {
         $this->error = $e->getMessage();
         logger($this->error);
         return false;
      }

   }


   // Get result set as object
   public function fetchAll() {
      $this->execute();
      return $this->stmt->fetchAll(PDO::FETCH_OBJ);
   }

   // Get single record as object
   public function fetch() {
      $this->execute();
      return $this->stmt->fetch(PDO::FETCH_OBJ);
   }

   // Get single result as string
   public function fetchString() {
      $this->execute();
      $result = $this->stmt->fetch(PDO::FETCH_ASSOC);
      if ($result === false || empty($result)) {
         return null;
      }
      return reset($result);
   }

   // Get result set as array
   public function fetchArr() {
      $this->execute();
      return $this->stmt->fetchAll(PDO::FETCH_ASSOC);
   }

   // Get result set as associate array (named keys)
   public function fetchAssoc() {
      $this->execute();
      return $this->stmt->fetch(PDO::FETCH_ASSOC);
   }

   // Get row count
   public function rowCount() {
      return $this->stmt->rowCount();
   }

   // Get last insert ID
   public function lastInsertId() {
      return $this->dbh->lastInsertId();
   }

   // Transaction support
   public function beginTransaction() {
      return $this->dbh->beginTransaction();
   }

   public function commit() {
      return $this->dbh->commit();
   }

   public function rollback() {
      return $this->dbh->rollBack();
   }

}

