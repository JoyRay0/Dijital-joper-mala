<?php

namespace App\Controllers;

use PDOException;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Message\ResponseInterface as Response;
use Src\Database\Mysql as Database;
use Src\Helper\CacheHelper as Cache;
use Src\Helper\HttpCodesHelper as Https;
use Src\Helper\LogHelper as Log;
use Src\Helper\ResponseHelper as ResHelper;
use Src\Helper\StatusHelper as Status;

class TrackerDTO{

    public ?string $deviceId = null;
    public ?string $androidVersion = null;
    public ?string $sdkVersion = null;
    public ?string $countryCode = null;
    public ?string $lastOpen = null;
    public ?string $deviceName = null;
    public ?array $activityData = null;

}


class Tracker{

    public function tracker(Request $request, Response $response){

        $trackerData = (!empty($request->getParsedBody())) ? $request->getParsedBody() : [];

        /* Tracker body check */

        if(empty($trackerData)){

            Log::writeNormalLog("Tracker_Data", "Empty tracker data");

            return ResHelper::errorResponse(
                $response,
                Https::BadRequest->value
            );

        }

        if(!$this->validateTrackerData($trackerData)){

            Log::writeErrorLog("Invalid tracker data");

            return ResHelper::errorResponse(
                $response,
                Https::BadRequest->value
            );

        }


        $tracker_dto = new TrackerDTO();

        $tracker_dto->deviceId = strip_tags(trim($trackerData['device_id']));
        $tracker_dto->androidVersion = strip_tags(trim($trackerData['android_version']));
        $tracker_dto->sdkVersion = strip_tags(trim($trackerData['sdk_version']));
        $tracker_dto->countryCode = strip_tags(trim($trackerData['country_code']));
        $tracker_dto->lastOpen = strip_tags(trim($trackerData['last_open']));
        $tracker_dto->deviceName = strip_tags(trim($trackerData['device_name']));
        $tracker_dto->activityData = $trackerData['activity_data'];

        try{

            $db = new Database();

            /* Insert device information */

            $db->insertOneDeviceData(
                $tracker_dto->deviceId,
                $tracker_dto->androidVersion,
                $tracker_dto->sdkVersion,
                $tracker_dto->countryCode,
                $tracker_dto->lastOpen,
                $tracker_dto->deviceName
            );

            /* Insert activity data */

            foreach ($tracker_dto->activityData as $final_activity){

                $db->insertOneActivity(
                    strip_tags(trim($final_activity['activity'])),
                    strip_tags(trim($final_activity['duration']))
                );

            }//loop

            return ResHelper::jsonResponse(
                $response,
                Https::Success->value,
                [
                    "status" => Status::Success->value
                ]
            );

        }catch(PDOException $e){

            Log::writeErrorLog($e->getMessage());

            return ResHelper::errorResponse(
                $response,
                Https::ServerError->value
            );

        }
    
    }

    private function validateTrackerData(array $trackerData) : bool {

        $requiredFields = [
            "device_id" => "string", 
            "android_version" => "string", 
            "sdk_version" => "string", 
            "country_code" => "string", 
            "last_open" => "string",
            "device_name" => "string",
            "activity_data" => "array"
        ];

        $tracker = new TrackerDTO();

        $tracker->deviceId = trim($trackerData['device_id']);
        $tracker->androidVersion = trim($trackerData['android_version']);
        $tracker->sdkVersion = trim($trackerData['sdk_version']);
        $tracker->countryCode = trim($trackerData['country_code']);
        $tracker->lastOpen = trim($trackerData['last_open']);
        $tracker->deviceName = trim($trackerData['device_name']);
        $tracker->activityData = ($trackerData['activity_data']);

        foreach ($requiredFields as $field => $type){

            if(!isset($trackerData[$field]) || 
            get_debug_type($trackerData[$field]) !== $type ||
            empty($field)
            ){

                Log::writeNormalLog("Tracker_Data", " Filed = $field");

                return false;

            }

        }//loop

        //Check valid device information

        if(
            !preg_match("/^[a-zA-Z0-9]+$/", $tracker->deviceId) ||
            !preg_match("/^[0-9]+$/", $tracker->androidVersion) ||
            !preg_match("/^[0-9]+$/", $tracker->sdkVersion) ||
            !preg_match("/^[A-Z]{2}+$/", $tracker->countryCode) || 
            !preg_match("/^[a-zA-Z0-9 ]+$/", $tracker->deviceName) || 
            !preg_match("/^[0-9-]+$/", $tracker->lastOpen)
        ){

            //file_put_contents(__DIR__ . "/invalid_tracker.json", json_encode($trackerData, JSON_PRETTY_PRINT));

            Log::writeNormalLog("Tracker_Data_Device_Information", "Device information regex not matched");

            return false;

        }

        /* Validate tracker data*/

        if(empty($trackerData["activity_data"])){

            //file_put_contents(__DIR__ . "/invalid_tracker.json", json_encode($trackerData, JSON_PRETTY_PRINT));

            Log::writeNormalLog("Tracker_Data_Activity", "Empty activity array found");

            return false;

        }

        foreach ($trackerData["activity_data"] as $activityData){

            if(!is_array($activityData) || 
            !isset($activityData["activity"], $activityData["duration"]) 
            
            ){

                //file_put_contents(__DIR__ . "/invalid_tracker.json", json_encode($trackerData, JSON_PRETTY_PRINT));

                Log::writeNormalLog("Tracker_Data_Activity", "Empty Activity or filed not matched");

                return false;

            }

        }//loop

        //Check valid activity name and duration

        foreach ($trackerData['activity_data'] as $activity){

            if(!preg_match("/^[a-zA-Z0-9_]+$/", $activity['activity']) || 
            $activity['duration'] <= 0
            ){

                //file_put_contents(__DIR__ . "/invalid_tracker.json", json_encode($trackerData, JSON_PRETTY_PRINT));

                Log::writeNormalLog("Tracker_Data_Activity", "Regex not matched");

                return false;

            }

        };

        //file_put_contents(__DIR__ . "/validTracker.json", json_encode($trackerData, JSON_PRETTY_PRINT));

        return true;

    }//fun end

}