<?php

namespace Src\Database;

use PDO;
use PDOException;
use Src\Helper\HttpCodesHelper as http;
use Src\Helper\LogHelper as log;

class Mysql{

    private ?PDO $connection = null;

    private string $informationTable = "jop_mala_info1";
    private string $mantraTable = "mantras";
    private string $activityTable = "activity";
    private string $trackerTable = "tracker";
    private string $admin = "admin";

    public function __construct()
    {

        if($this->connection == null){

            $databaseHost = $_ENV['DB_HOST'];
            $databaseName = $_ENV['DB_NAME'];
            $databaseUser = $_ENV['DB_USER'];
            $databasePassword = $_ENV['DB_PASSWORD'];

            $dsn = "mysql:host=$databaseHost; dbname=$databaseName; charset=utf8";

            try{

                $this->connection = new PDO($dsn, $databaseUser, $databasePassword,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_PERSISTENT => true
                ]);


                /*
                * Create Activity table
                */

                $this->connection->exec(
                    "CREATE TABLE IF NOT EXISTS $this->activityTable (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    activity_name TEXT UNIQUE NOT NULL,
                    duration INT DEFAULT 0
                    )"
                );

                /*
                * Create Tracker table
                */

                $this->connection->exec(
                    "CREATE TABLE IF NOT EXISTS $this->trackerTable (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    device_id TEXT UNIQUE NOT NULL,
                    android_version TEXT NOT NULL,
                    sdk_version TEXT NOT NULL,
                    country_code TEXT NOT NULL,
                    device_name TEXT NOT NULL,
                    last_open TEXT NOT NULL
                    )"
                );

                /*
                $this->connection->exec(
                    "CREATE INDEX idx_device_id ON $this->trackerTable(device_id)"
                );
                */

            }catch(PDOException $e){

                log::writeErrorLog($e->getMessage());

            }

        }
        
    }

    public function insertInformation(
        string $question,
        string $answer
    ) : bool{

        $stmt = $this->connection->prepare(
            "INSERT INTO {$this->informationTable} (question, answer) VALUES (?, ?)"
        );

        return $stmt->execute([$question, $answer]);

    } 

    public function getAllInformation() : array{

        $stmt = $this->connection->query(
            "SELECT * FROM $this->informationTable"
        );

        return $stmt->fetchAll();
    }

    public function insertMantra(
        string $title,
        string $mantra
    ) : bool{

        $stmt = $this->connection->prepare(
            "INSERT INTO {$this->mantraTable} (title, mantra) VALUES (?, ?)"
        );

        return $stmt->execute([$title, $mantra]);

    } 

    public function getAllMantra() : array{

        $stmt = $this->connection->query(
            "SELECT * FROM $this->mantraTable"
        );

        return $stmt->fetchAll();

    }

    public function insertOneActivity(
        string $activityName,
        int $duration
    ) : bool {

        $activityColumnName = "activity_name";
        $activityColumnDuration = "duration";

        /*
        * First check activity already save or not
        */

        $oldActivityData = $this->connection->prepare(
            "SELECT $activityColumnName, $activityColumnDuration FROM $this->activityTable WHERE $activityColumnName = ?"
        );

        $oldActivityData->execute([$activityName]);

        $oldDataResult = $oldActivityData->fetch();

        if($oldDataResult !== false){

            $updateStmt = $this->connection->prepare(
                "UPDATE $this->activityTable SET $activityColumnDuration = ? WHERE $activityColumnName = ?"
            );

            $totalDuration = ($oldDataResult[$activityColumnDuration] + $duration);

            $updateStmt->execute([$totalDuration, $activityName]);

            return true;

        }

        /*
        * If not found in database then insert it.
        */

        $stmt = $this->connection->prepare(
            "INSERT INTO $this->activityTable ($activityColumnName, $activityColumnDuration) VALUES (?, ?)"
        );

        return $stmt->execute([$activityName, $duration]);

    }

    public function getActivityData() : array{

        $stmt = $this->connection->query(
            "SELECT * FROM $this->activityTable"
        );

        return $stmt->fetchAll();

    }

    public function insertOneDeviceData(
        string $device_id,
        string $android_version,
        string $sdk_version,
        string $country_code,
        string $last_open,
        string $device_name
    ){

        $trackDeviceId = "device_id";
        $trackAndroidVersion = "android_version";
        $trackSqkVersion = "sdk_version";
        $trackCountryCode = "country_code";
        $trackDeviceName = "device_name";
        $trackLastOpen = "last_open";

        /*
        * Check device id in database if already added in database then update it. 
        *
        */

        $oldDeviceData = $this->connection->prepare(
            "SELECT $trackDeviceId FROM $this->trackerTable WHERE $trackDeviceId = ?"
        );

        $oldDeviceData->execute([$device_id]);

        $result = $oldDeviceData->fetchColumn();

        if($result !== false){

            $updateStmt = $this->connection->prepare(
                "UPDATE $this->trackerTable SET $trackAndroidVersion = ?, $trackSqkVersion = ?, $trackCountryCode = ?, $trackDeviceName = ? ,$trackLastOpen  = ? WHERE $trackDeviceId = ?"
            );

            $updateStmt->execute([
                $android_version,
                $sdk_version,
                $country_code,
                $device_name,
                $last_open,
                $device_id
            ]);

            return;

        }

        /*
        * If device id not found in database then insert it.
        *
        */

        $stmt = $this->connection->prepare(
            "INSERT INTO $this->trackerTable (
            $trackDeviceId, 
            $trackAndroidVersion, 
            $trackSqkVersion, 
            $trackCountryCode,
            $trackDeviceName,
            $trackLastOpen
            ) VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $device_id, 
            $android_version, 
            $sdk_version, 
            $country_code,
            $device_name,
            $last_open
        ]);

    }

    public function getTotalDviceDataCount() : int{

        $stmt = $this->connection->query(
            "SELECT COUNT(*) FROM $this->trackerTable"
        );

        $rowCount = $stmt->fetchColumn();

        return (int) $rowCount;

    }

    public function getDeviceData() : array{

        $stmt = $this->connection->query(
            "SELECT * FROM $this->trackerTable"
        );

        $result = $stmt->fetchAll();

        return $result;

    }

    public function isAdmin(
        string $email,
        string $password
    ) : bool {

        $isAdmin = false;

        $stmt = $this->connection->prepare(
            "SELECT * FROM $this->admin WHERE email = ? LIMIT 1"
        );

        $stmt->execute([$email]);

        $result = $stmt->fetch();

        if($result !== false && password_verify($password, $result['password'])){

            $isAdmin = true;

        }else{

            $isAdmin = false;

        }

        return $isAdmin;
        
    }

}