<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReraController extends Controller
{
    // 1. Get all processes (SNO, PROCESS) from `airport` table
    public function getProcesses()
    {
        $processes = DB::table('rera')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }
    //----------------get plants which are in airport table-------------
    public function getPlants()
    {
        $plants = DB::table('rera_store')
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
        $data = DB::table('rera_store')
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

        $stepDetails = DB::table('rera_store')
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

    public function reraStore(Request $request)
    {
        Log::info('⚡️ ReraSubmission.store() - Incoming request data', $request->all());

        // 1. Validate request - This part is already correct for an array of files.
        $validated = $request->validate([
            'loc'       => 'required|string|max:255',
            'process'     => 'required|string|max:255',
            'applyDate' => 'required|date',
            'prjName'     => 'required|string|max:255',
            'address'          => 'required|string|max:500',
            'comments'         => 'nullable|string|max:500',
            'UPLOAD_DOC'       => 'nullable|array', // Validates that UPLOAD_DOC is an array
            'UPLOAD_DOC.*'     => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480', // Validates each item in the array
        ]);
    
        // 2. Handle file uploads
        $uploadDocPaths = [];

        // ✅ CRUCIAL FIX: The foreach loop is the correct way to handle a file array.
        // We removed the incorrect `if ($request->hasFile('UPLOAD_DOC'))` check.
        // If no files are sent, this loop will simply not run, which is perfect.
        if ($request->file('UPLOAD_DOC')) {
            foreach ($request->file('UPLOAD_DOC') as $file) {
                // Store the file in a 'rera_docs' subfolder within your public storage
                $path = $file->store('uploads/rera_docs', 'public');
                $uploadDocPaths[] = [
                    'stored_path' => $path,
                    'file_name'   => $file->getClientOriginalName()
                ];
            }
        }
        
        Log::info('📁 Processed ' . count($uploadDocPaths) . ' files.');
    
        // 3. Prepare data for database insertion
        $data = [
            'LOC'          => $validated['loc'],
            'PROCESS'      => $validated['process'],
            'APPLY_DT'     => $validated['applyDate'],
            'PROJECT_NAME' => $validated['prjName'],
            'ADDRESS'      => $validated['address'],
            'COMMENTS'     => $validated['comments'] ?? null,
            // Encode the file information array into a JSON string for storage
            'UPLOAD_DOC'   => json_encode($uploadDocPaths),
            // 'UPDATED'      => 'YES', // Set initial status
            'created_at'   => now(),
            'updated_at'   => now(),
        ];
    
        try {
            // 4. Insert data and get the new record's ID
            $insertSNO = DB::table('rera_store')->insertGetId($data);
    
            // Fetch the newly created record to return in the response
            $rera = DB::table('rera_store')->where('SNO', $insertSNO)->first();
    
            return response()->json([
                'message' => 'RERA application submitted successfully!',
                'data'    => $rera
            ], 201); // 201 Created status
    
        } catch (\Exception $e) {
            Log::error('❌ ReraSubmission.store() - Database insert failed', ['error' => $e->getMessage()]);
            
            // If any issue occurs during insert, return a server error
            return response()->json([
                'message' => 'Database operation failed!',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
    public function reraModify(Request $request)
    {
        Log::info('⚡️ Rera.modify() - Incoming request data', $request->all());

        // 1. VALIDATION (No changes here)
        $validated = $request->validate([
            'loc'           => 'required|string|max:255',
            'process'       => 'required|string|max:255',
            'applyDate'     => 'required|date',
            'fromDate'      => 'nullable|date',
            'toDate'        => 'nullable|date',
            'prjName'       => 'nullable|string|max:255',
            'address'       => 'nullable|string',
            'comments'      => 'nullable|string',
            'pending_task'  => 'nullable|string|max:255',
            'task_status'   => 'nullable|string|max:255',
            'UPLOAD_DOC'    => 'nullable|array',
            'UPLOAD_DOC.*'  => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:20480',
        ]);

        // ... (Steps 2, 3, 4 for finding record and processing files are unchanged) ...
        $existingRecord = DB::table('rera_store')->where('LOC', $validated['loc'])->where('PROCESS', $validated['process'])->first();
        if (!$existingRecord) {
            return response()->json(['message' => 'Record to update not found.'], 404);
        }
        $newlyUploadedFiles = [];
        if ($request->file('UPLOAD_DOC')) {
            foreach ($request->file('UPLOAD_DOC') as $file) {
                $path = $file->store('uploads/rera_docs', 'public');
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

         // ✅ START: ADDED LOGIC TO SAVE fromDate and toDate
        // If the request for the 3rd step includes fromDate and toDate, add them to the update array.
        // Assuming your DB columns are named FROM_DT and TO_DT.
        if ($request->has('fromDate')) {
            $updateData['FRM_DT'] = $validated['fromDate'];
        }
        if ($request->has('toDate')) {
            $updateData['TO_DT'] = $validated['toDate'];
        }
        // ✅ END: ADDED LOGIC

        if ($request->has('prjName') && !empty($validated['prjName'])) {
            $updateData['PROJECT_NAME'] = $validated['prjName'];
        }
        if ($request->has('address') && !empty($validated['address'])) {
            $updateData['ADDRESS'] = $validated['address'];
        }

        // ⭐ START: FINAL LOGIC WITH "COMPLETED" STATE ⭐
        if ($validated['process'] === 'Status of the Application' && $request->has('pending_task'))
        {
            // Always save the level the frontend sends.
            $updateData['LEVEL'] = $validated['pending_task'];
            
            $statusToSave = $validated['task_status'];

            // SPECIAL CONDITION: Check for the final completion state.
            if ($validated['pending_task'] === 'Level 4' && $validated['task_status'] === 'Yes') {
                $statusToSave = 'Completed';
            }
            
            // Save the determined status ("Yes", "No", or "Completed").
            $updateData['LEVEL_STATUS'] = $statusToSave; 

            Log::info('✅ Rera.modify() - Processed Level Logic', [
                'level_set' => $validated['pending_task'], 
                'status_set' => $statusToSave,
            ]);
        }
        // ⭐ END: FINAL LOGIC
        // 6. Execute the update (No changes here)
        try {
            DB::table('rera_store')->where('SNO', $existingRecord->SNO)->update($updateData);
            Log::info('✅ Rera.modify() - Update successful for SNO: ' . $existingRecord->SNO);
            return response()->json(['message' => 'Record updated successfully'], 200);
        } catch (\Exception $e) {
            Log::error('❌ Rera.modify() - Database update failed', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Failed to update record.'], 500);
        }
    }

    public function reraStoreUpdt(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('rera_store')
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
