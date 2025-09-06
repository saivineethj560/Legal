<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class WaterController extends Controller
{
    // 1. Get all processes (SNO, PROCESS) from `airport` table
    public function getProcesses()
    {
        $processes = DB::table('water')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }
    //----------------get plants which are in airport table-------------
    public function getPlants()
    {
        $plants = DB::table('water_store')
                    ->select('loc')
                    ->distinct()
                    ->get();
   
        return response()->json($plants);
    }

    public function getStepDetails($plant, $process)
    {
        $plant = urldecode($plant);
        $process = urldecode($process);

        $stepDetails = DB::table('water_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->first(); // 👈 returns single row as object

        // if (!$stepDetails) {
        //     return response()->json(['message' => 'No data found'], 404);
        // }

        return response()->json([
            'SNO'          => $stepDetails->SNO          ?? null,
            'LOC'         => $stepDetails->LOC          ?? null,
            'PROCESS'     => $stepDetails->PROCESS      ?? null,
            'APPLY_DT'   => $stepDetails->APPLY_DT     ?? null,
            'COMMENTS'    => $stepDetails->COMMENTS     ?? null,
            'NO_OF_FLATS' => $stepDetails->NO_OF_FLATS  ?? null,
            'PLAN_DOC_PATH' => $stepDetails->PLAN_DOC_PATH ?? null,
            'PLAN_DOC_NAME' => $stepDetails->PLAN_DOC_NAME ?? null,
            'TITLE_DOC_PATH'=> $stepDetails->TITLE_DOC_PATH ?? null,
            'TITLE_DOC_NAME'=> $stepDetails->TITLE_DOC_NAME ?? null,
            'OTH_DOC_PATH'  => $stepDetails->OTH_DOC_PATH ?? null,
            'OTH_DOC_NAME'  => $stepDetails->OTH_DOC_NAME ?? null,
        ]);
    }

    public function store(Request $request)
    {
        \Log::info('⚡️ WaterSubmission.store() - Incoming request data', $request->all());
    
        // ✅ Validate input
        $validated = $request->validate([
            'loc'              => 'required|string',
            'process'          => 'required|string',
            'applyDate'        => 'required|date',
            'comments'         => 'nullable|string',
            'noOfFlats'        => 'required|integer',
            'amountPaid'       => 'nullable|numeric',
            'KLD'              => 'nullable|string',
    
            // ✅ Multiple file fields
            'Plan_Doc.*'       => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'Title_Doc.*'      => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'Oth_Doc.*'        => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'Feasibility_Doc.*'=> 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'AmountPaid_Doc.*' => 'nullable|file|mimes:pdf,doc,docx,jpg,png|max:2048',
        ]);
    
        // ✅ File upload helper
        $storeFiles = function ($files) {
            $paths = [];
            $names = [];
            if ($files) {
                foreach ($files as $file) {
                    $path = $file->store('water_docs', 'public');
                    $paths[] = $path;
                    $names[] = $file->getClientOriginalName();
                }
            }
            return [$paths, $names];
        };
    
        // ✅ Handle multiple uploads
        [$planPaths, $planNames]  = $storeFiles($request->file('Plan_Doc'));
        [$titlePaths, $titleNames]= $storeFiles($request->file('Title_Doc'));
        [$othPaths, $othNames]    = $storeFiles($request->file('Oth_Doc'));
        [$feasPaths, $feasNames]  = $storeFiles($request->file('Feasibility_Doc'));
        [$amountPaidPaths, $amountPaidNames] = $storeFiles($request->file('AmountPaid_Doc'));
    
        // ✅ Insert into DB (removed DOCUMENT columns)
        DB::table('water_store')->insert([
            'LOC'              => $validated['loc'],
            'PROCESS'          => $validated['process'],
            'APPLY_DT'         => $validated['applyDate'],
            'COMMENTS'         => $validated['comments'] ?? '',
            'NO_OF_FLATS'      => $validated['noOfFlats'],
            'AMOUNT_PAID'      => $validated['amountPaid'] ?? null,
            'KLD'              => $validated['KLD'] ?? null,
    
            'PLAN_DOC_PATH'    => json_encode($planPaths),
            'PLAN_DOC_NAME'    => json_encode($planNames),
            'TITLE_DOC_PATH'   => json_encode($titlePaths),
            'TITLE_DOC_NAME'   => json_encode($titleNames),
            'OTH_DOC_PATH'     => json_encode($othPaths),
            'OTH_DOC_NAME'     => json_encode($othNames),
            'FEAS_DOC_PATH'    => json_encode($feasPaths),
            'FEAS_DOC_NAME'    => json_encode($feasNames),
            'AMOUNT_PAID_DOC_PATH' => json_encode($amountPaidPaths),
            'AMOUNT_PAID_DOC_NAME' => json_encode($amountPaidNames),
        ]);
    
        \Log::info('✅ WaterSubmission.store() - Insert successful');
    
        return response()->json([
            'message' => 'Form submitted successfully'
        ], 201);
    }
    
    

    public function waterModify(Request $request)
    {
        Log::info('⚡️ WaterSubmission.update() - Incoming request data', $request->all());
        // 1. Validate the incoming data (same as store)
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'required|date',
            'comments'      => 'nullable|string',
            'noOfFlats'      => 'required|integer',
            'Plan_Doc.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'Title_Doc.*'   => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'Oth_Doc.*'    => 'nullable|file|mimes:pdf,jpg,png,doc,docx|max:20240',
        ]);

        // 2. Find the existing record to update
        $existingRecord = DB::table('water_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->first();

        // If no record is found, return an error
        if (!$existingRecord) {
            Log::error('❌ WaterSubmission.update() - Record not found', $validated);
            return response()->json(['message' => 'Record to update not found.'], 404);
        }

        // 3. Process the NEWLY uploaded files (if any)
        $storeFiles = function ($files) {
            $paths = [];
            $names = [];
            if ($files) {
                foreach ($files as $file) {
                    $path = $file->store('water_docs', 'public');
                    $paths[] = $path;
                    $names[] = $file->getClientOriginalName();
                }
            }
            return [$paths, $names];
        };

        [$newPlanPaths, $newPlanNames] = $storeFiles($request->file('Plan_Doc'));
        [$newTitlePaths, $newTitleNames] = $storeFiles($request->file('Title_Doc'));
        [$newOthPaths, $newOthNames]   = $storeFiles($request->file('Oth_Doc'));


        // 4. MERGE new file data with existing file data
        // Helper function to decode old JSON, merge with new data, and re-encode
        $mergeDocs = function ($existingJson, array $newItems) {
            // Decode existing JSON into a PHP array. Default to an empty array if null/invalid.
            $existingItems = json_decode($existingJson ?? '[]', true);
            // Merge the old array with the new one
            $mergedItems = array_merge($existingItems, $newItems);
            // Re-encode the merged array back to a JSON string
            return json_encode($mergedItems);
        };

        $finalPlanPaths = $mergeDocs($existingRecord->PLAN_DOC_PATH, $newPlanPaths);
        $finalPlanNames = $mergeDocs($existingRecord->PLAN_DOC_NAME, $newPlanNames);

        $finalTitlePaths = $mergeDocs($existingRecord->TITLE_DOC_PATH, $newTitlePaths);
        $finalTitleNames = $mergeDocs($existingRecord->TITLE_DOC_NAME, $newTitleNames);

        $finalOthPaths = $mergeDocs($existingRecord->OTH_DOC_PATH, $newOthPaths);
        $finalOthNames = $mergeDocs($existingRecord->OTH_DOC_NAME, $newOthNames);

        // 5. Update the record in the database
        DB::table('water_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'APPLY_DT'       => $validated['applyDate'],
                'COMMENTS'       => $validated['comments'] ?? '',
                'NO_OF_FLATS'     => $validated['noOfFlats'],
                'PLAN_DOC_PATH'  => $finalPlanPaths,
                'PLAN_DOC_NAME'  => $finalPlanNames,
                'TITLE_DOC_PATH'  => $finalTitlePaths,
                'TITLE_DOC_NAME'  => $finalTitleNames,
                'OTH_DOC_PATH'   => $finalOthPaths,
                'OTH_DOC_NAME'   => $finalOthNames,
            ]);

        Log::info('✅ WaterSubmission.update() - Update successful for LOC: ' . $validated['loc']);

        return response()->json([
            'message' => 'Record updated successfully'
        ], 200);
    }

    public function waterStoreUpdt(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('water_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'UPDATED'    => 'YES',
            ]);

            // if($validated['process'] == 'Environment Clearence')
            // {
            //     DB::table('amendments')->insert([
            //    'LOC' => $request->loc,
            //    'CATEGORY' => 'EC',
            //    'PROCESS' => 'Pollution Control Board'
            //     ]);
            // }
            
        // ✅ 3. Return success/failure response
        if ($affected) {
            return response()->json([
                'message' => 'Record updated successfully',
                'updated' => true
            ]);
        } else {
            return response()->json([
                'message' => 'No matching record found',
                'updated' => false
            ], 404);
        }
    }

    public function getStepData(Request $request)
    {
        $plant = $request->query('plant'); // or $request->get('plant');

        if (!$plant) {
            return response()->json(['error' => 'Missing plant parameter'], 400);
        }

        // Assuming your table is 'airport_processes' or similar
        $data = DB::table('water_store')
            ->where('LOC', $plant)
            ->select('*') // Add other columns if needed
            ->orderBy('SNO') // Optional: ensure steps are in sequence
            ->get();

        return response()->json($data);
    }
}
