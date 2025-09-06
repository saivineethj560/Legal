
<?php

use App\Http\Controllers\AuthController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\ProcessController;
use App\Http\Controllers\AirportController;
use App\Http\Controllers\WaterController;
use App\Http\Controllers\ReraController;
use App\Http\Controllers\FireController;
use App\Http\Controllers\AmendmentController;


Route::get('/test', function () {
    return response()->json(['message' => 'API is working']);
});

Route::post('/login', [AuthController::class, 'login']);
Route::get('processname', [ProcessController::class, 'getProcessName']);

Route::get('/pcb-store/{loc}', [ProcessController::class, 'getPcbStoreByLoc']);
Route::post('/pollution-update', [ProcessController::class, 'pollutionUpdate']);
Route::post('/pcb-store-update', [ProcessController::class, 'pcbStoreUpdt']);

Route::get('/pcb-processes', [ProcessController::class, 'getProcesses']);
// Route::get('/pcb-details', [ProcessController::class, 'getDetails']);


Route::post('/pollution-submit', [ProcessController::class, 'store']);
Route::get('/plants', [ProcessController::class, 'getPlants']);
Route::get('/amnd_plants', [AmendmentController::class, 'getamnd_Plants']);
Route::get('/categories/{plant}', [AmendmentController::class, 'getCategoriesForPlant']);

Route::post('/amendments',[AmendmentController::class, 'store']);
Route::post('/airport-amendment-submit', [AmendmentController::class, 'updtAirportAmendment']);
Route::post('/ec-amendment-submit', [AmendmentController::class, 'submitAmendmentEC']);
Route::post('/ec-amendment-updt', [AmendmentController::class, 'updtAmendmentEC']);
Route::post('/ec-amendment-update', [AmendmentController::class, 'amend_updt_ec']);
Route::post('/cfe-amendment-submit', [AmendmentController::class, 'submitAmendmentCFE']);
Route::post('/cfe-amendment-updt', [AmendmentController::class, 'updtAmendmentCFE']);
Route::post('/cfe-amendment-update', [AmendmentController::class, 'amend_updt_cfe']);
Route::get('/amendment-data/{loc}/{process}', [AmendmentController::class, 'getAmendmentData']);
Route::get('/amendments/{loc}/{process}',[AmendmentController::class, 'check']);
Route::post('/delete-amendment-file',[AmendmentController::class, 'deleteAmendmentFile']);
Route::post('/delete-edit-file',[ProcessController::class, 'deleteEditFile']);

Route::post('/check-plant-exists', [ProcessController::class, 'checkPlant']);
Route::get('/master', [MasterController::class, 'GetMasterDataAll']);

//-------------airport----------------
Route::get('/airport-process', [AirportController::class, 'getProcesses']);
Route::post('/airport-submit', [AirportController::class, 'store']); 
Route::post('/airport-modify', [AirportController::class, 'airportModify']);
Route::post('/airport-update', [AirportController::class, 'airportStoreUpdt']);
Route::get('/airport-plants', [AirportController::class, 'getPlants']);
Route::get('/airport-data', [AirportController::class, 'getStepData']);
Route::get('/airport-step-details/{plant}/{process}', [AirportController::class, 'getStepDetails']);
Route::get('/airport-amendment-status', [AirportAmendmentController::class, 'checkStatus']);

//-------------airport----------------
Route::get('/water-process', [WaterController::class, 'getProcesses']);
Route::get('/water-plants', [WaterController::class, 'getPlants']);
Route::post('/water-submit', [WaterController::class, 'store']);
Route::post('/water-modify', [WaterController::class, 'waterModify']);
Route::post('/water-update', [WaterController::class, 'waterStoreUpdt']);
Route::get('/water-data', [WaterController::class, 'getStepData']);
Route::get('/water-step-details/{plant}/{process}', [WaterController::class, 'getStepDetails']);

//--------------rera---------------------------
Route::get('/rera-process', [ReraController::class, 'getProcesses']);
Route::get('/rera-plants', [ReraController::class, 'getPlants']);
Route::get('/rera-data', [ReraController::class, 'getStepData']);
Route::get('/rera-step-details/{plant}/{process}', [ReraController::class, 'getStepDetails']);
Route::post('rera-submit',[ReraController::class,'reraStore']);
Route::post('/rera-modify', [ReraController::class, 'reraModify']);
Route::post('/rera-update', [ReraController::class, 'reraStoreUpdt']);

//---------------Fire--------------------------------------------------
Route::get('/fire-process', [FireController::class, 'getProcesses']);
Route::post('fire-submit',[FireController::class,'fireStore']);
Route::get('/fire-plants', [FireController::class, 'getPlants']);
Route::get('/fire-data', [FireController::class, 'getStepData']);
Route::get('/fire-step-details/{plant}/{process}', [FireController::class, 'getStepDetails']);
Route::post('/fire-update', [FireController::class, 'fireStoreUpdt']);
Route::post('/fire-modify', [FireController::class, 'fireModify']);

?>
