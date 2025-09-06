<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class FireController extends Controller
{
    // 1. Get all processes (SNO, PROCESS) from `airport` table
    public function getProcesses()
    {
        $processes = DB::table('fire')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }
    //----------------get plants which are in airport table-------------
    public function getPlants()
    {
        $plants = DB::table('fire_store')
                    ->select('loc')
                    ->distinct()
                    ->get();
   
        return response()->json($plants);
    }

    //---------------------get step data ------------------------
    public function getStepData(Request $request)
    {
        $plant = $request->query('plant'); // or $request->get('plant');

        if (!$plant) {
            return response()->json(['error' => 'Missing plant parameter'], 400);
        }

        // Assuming your table is 'airport_processes' or similar
        $data = DB::table('fire_store')
            ->where('LOC', $plant)
            ->select('*') // Add other columns if needed
            ->orderBy('SNO') // Optional: ensure steps are in sequence
            ->get();

        return response()->json($data);
    }

    //-----------------get step details-----------------------
    public function getStepDetails($plant, $process)
    {
        $plant = urldecode($plant);
        $process = urldecode($process);

        $stepDetails = DB::table('fire_store')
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
            'PROJECT_NAME' => $stepDetails->PROJECT_NAME  ?? null,
            'ADDRESS' => $stepDetails->ADDRESS ?? null,
            'UPLOAD_DOC' => $stepDetails->UPLOAD_DOC ?? null,
            'LEVEL' => $stepDetails->LEVEL ?? null,
            'LEVEL_STATUS' => $stepDetails->LEVEL_STATUS ?? null,
            'FRM_DT' => $stepDetails->FRM_DT ?? null,
            'TO_DT' => $stepDetails->TO_DT ?? null,
            // 'TITLE_DOC_PATH'=> $stepDetails->TITLE_DOC_PATH ?? null,
            
        ]);
    }

    public function fireStore(Request $request)
    {
        Log::info('⚡️ FireSubmission.store() - Incoming request data', $request->all());
    
        // 1. Validate all fields
        $validated = $request->validate([
            'loc'               => 'required|string|max:255',
            'process'           => 'required|string|max:255',
            'applyDate'         => 'nullable|date',
            // 'ProjectName'       => 'required|string|max:255',
            'comments'          => 'nullable|string|max:500',
            // 'address'           => 'required|string|max:500',
            // 'noOfFlats'         => 'nullable|string|max:255',
            // 'noOfTowers'        => 'nullable|string|max:255',
            // 'BuildArea'         => 'nullable|string|max:255',
            // 'ProjectArea'       => 'nullable|string|max:255',
            // 'TotalArea'         => 'nullable|string|max:255',
            'feePaid'           => 'nullable|string|max:5',
            'feeAmount'         => 'nullable|string|max:50',
            'acknowledgeName'   => 'nullable|string|max:255',
            // 'towerFlats'        => 'nullable|string', // Should be JSON string from frontend
            // File arrays
            'New_Doc'           => 'nullable|array',
            'New_Doc.*'         => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
            'Acknowledge_Doc'   => 'nullable|array',
            'Acknowledge_Doc.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
        ]);
    
        // 2. Handle main document files
        $newDocPaths = [];
        if ($request->file('New_Doc')) {
            foreach ($request->file('New_Doc') as $file) {
                $path = $file->store('/fire_new_docs', 'public');
                $newDocPaths[] = [
                    'stored_path' => $path,
                    'file_name'   => $file->getClientOriginalName(),
                ];
            }
        }
    
        // 3. Handle acknowledgement receipt files
        $ackDocPaths = [];
        if ($request->file('Acknowledge_Doc')) {
            foreach ($request->file('Acknowledge_Doc') as $file) {
                $path = $file->store('/ack_docs', 'public');
                $ackDocPaths[] = [
                    'stored_path' => $path,
                    'file_name'   => $file->getClientOriginalName()
                ];
            }
        }
    
        Log::info('📁 Application Files: ' . count($newDocPaths) . ', Ack Files: ' . count($ackDocPaths));
    
        // 4. Prepare data for database
        $data = [
            'LOC'               => $validated['loc'],
            'PROCESS'           => $validated['process'],
            'APPLY_DT'          => $validated['applyDate'],
            // 'PROJECT_NAME'      => $validated['ProjectName'],
            'COMMENTS'          => $validated['comments'] ?? null,
            // 'ADDRESS'           => $validated['address'],
            // 'NO_OF_FLATS'       => $validated['noOfFlats'] ?? null,
            // 'NO_OF_TOWERS'      => $validated['noOfTowers'] ?? null,
            // 'BUILD_AREA'        => $validated['BuildArea'] ?? null,
            // 'PROJECT_AREA'      => $validated['ProjectArea'] ?? null,
            // 'TOTAL_AREA'        => $validated['TotalArea'] ?? null,
            'FEE_PAID_STATUS'          => $validated['feePaid'] ?? null,
            'FEE_AMOUNT'        => $validated['feeAmount'] ?? null,
            'ACKNOWLEDGE_NAME'  => $validated['acknowledgeName'] ?? null,
            // 'TOWER_FLATS'       => $validated['towerFlats'] ?? null, // JSON string from frontend
            'UPLOAD_DOC'         => json_encode($newDocPaths),
            'ACK_DOC'           => json_encode($ackDocPaths),
            'created_at'        => now(),
            'updated_at'        => now(),
        ];
    
        try {
            // 5. Insert data and get new record ID
            $insertSNO = DB::table('fire_store')->insertGetId($data);
    
            // Fetch inserted record for response
            $app = DB::table('fire_store')->where('SNO', $insertSNO)->first();
    
            return response()->json([
                'message' => 'FIRE application submitted successfully!',
                'data'    => $app
            ], 201);
    
        } catch (\Exception $e) {
            Log::error('❌ FireSubmission.store() - Database insert failed', ['error' => $e->getMessage()]);
            return response()->json([
                'message' => 'Database operation failed!',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }


    public function fireModify(Request $request)
    {
        Log::info('⚡️ Rera.modify() - Incoming request data', $request->all());

        // 1. VALIDATION (No changes here)
        $validated = $request->validate([
            'loc'           => 'required|string|max:255',
            'process'       => 'required|string|max:255',
            'applyDate'     => 'nullable|date',
           
            'comments'      => 'nullable|string',
            'New_Doc'           => 'nullable|array',
            'New_Doc.*'         => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
            'Acknowledge_Doc'   => 'nullable|array',
            'Acknowledge_Doc.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
        ]);

        // ... (Steps 2, 3, 4 for finding record and processing files are unchanged) ...
        $existingRecord = DB::table('fire_store')->where('LOC', $validated['loc'])->where('PROCESS', $validated['process'])->first();
        if (!$existingRecord) {
            return response()->json(['message' => 'Record to update not found.'], 404);
        }
        $newlyUploadedFiles = [];
        if ($request->file('New_Doc')) {
            foreach ($request->file('New_Doc') as $file) {
                $path = $file->store('/fire_docs', 'public');
                $newlyUploadedFiles[] = ['stored_path' => $path, 'file_name' => $file->getClientOriginalName()];
            }
        }
        $existingFiles = json_decode($existingRecord->UPLOAD_DOC ?? '[]', true);
        if (!is_array($existingFiles)) { $existingFiles = []; }
        $mergedFiles = array_merge($existingFiles, $newlyUploadedFiles);

        // 5. Prepare the data for the database update
        $updateData = [
            'APPLY_DT'   => $validated['applyDate'],
            'COMMENTS'   => $validated['comments'] ?? $existingRecord->COMMENTS,
            'UPLOAD_DOC' => json_encode($mergedFiles),
        ];

       
       
        try {
            DB::table('fire_store')->where('SNO', $existingRecord->SNO)->update($updateData);
            Log::info('✅ Fire.modify() - Update successful for SNO: ' . $existingRecord->SNO);
            return response()->json(['message' => 'Record updated successfully'], 200);
        } catch (\Exception $e) {
            Log::error('❌ Fire.modify() - Database update failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update record.'], 500);
        }
    }
    //----------------------------update-------------------------------------
    public function fireStoreUpdt(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('fire_store')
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
    
}
