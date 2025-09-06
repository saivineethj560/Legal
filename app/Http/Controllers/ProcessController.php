<?php
namespace App\Http\Controllers;
use Illuminate\Support\Facades\Log;

use App\Models\PollutionSubmission;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

use function Laravel\Prompts\select;

class ProcessController extends Controller
{
    // app/Http/Controllers/ProcessController.php
    //----------------get plants which are in pcd table-------------
    public function getPlants()
    {
        $plants = DB::table('pcb_store')
                    ->select('loc')
                    ->distinct()
                    ->get();

        return response()->json($plants);
    }
    //------------get selected plant is already inserted or not----
    public function checkPlant(Request $request)
    {
        $exists = DB::table('pcb_store')
            ->where('loc', $request->loc)
            ->exists();

        return response()->json(['exists' => $exists]);
    }
    //----------get pcb data agianst the plant/loc------------
      // 1. Get all processes (SNO, PROCESS) from `pcb` table
    public function getProcesses()
    {
        $processes = DB::table('pcb')
            ->select('SNO', 'PROCESS')
            ->orderBy('SNO')
            ->get();

        return response()->json($processes);
    }

    // 2. Get store details (APPLY_DT, DOC_PATH) by plant from `pcb_store` table
    public function getPcbStoreByLoc($loc)
    {
        $storeData = DB::table('pcb_store')
            ->select('PROCESS', 'APPLY_DT', 'DOC_PATH','COMMENTS','UPDATED','EC_AMEND_DATE','EC_AMEND_DOC_PATH','EC_AMEND_DOC_NAME','EC_AMEND_COMMENTS','EC_AMEND_UPDATED','EC_AMEND_STATUS'
            ,'CFE_AMEND_DATE','CFE_AMEND_DOC_PATH','CFE_AMEND_DOC_NAME','CFE_AMEND_COMMENTS','CFE_AMEND_UPDATED','CFE_AMEND_STATUS')
            ->where('LOC', $loc)
            ->get();

        return response()->json($storeData);
    }


    public function getProcessName()
    {
        $processData = DB::table('pcb')
            ->select('PROCESS')
            ->where('LEVEL', 1)
            ->get();
        return response()->json([
            'process' => $processData
        ]);
    }

   public function store(Request $request)
    {
        // 1️⃣ Log request data
        \Log::info('⚡️ PollutionSubmission.store() - Incoming request data', $request->all());

        // 2️⃣ Validate input
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'required|date',
            'comments'      => 'nullable|string',
            'document'      => 'required|array',
            'document.*'    => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'doc_name'      => 'required|array',
            'doc_name.*'    => 'string',

        ]);

        // 3️⃣ Handle uploads
        $storedPaths = [];
        $storedNames = [];

        foreach ($request->file('document') as $index => $file) {
            $path = $file->store('pollution_docs', 'public');
            $storedPaths[] = $path;

            $storedNames[] = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
        }

        // 4️⃣ Insert new row
        DB::table('pcb_store')->insert([
            'LOC'       => $validated['loc'],
            'PROCESS'   => $validated['process'],
            'APPLY_DT'  => $validated['applyDate'],
            'COMMENTS'  => $validated['comments'] ?? '',
            'DOC_PATH'  => json_encode($storedPaths),
            'DOC_NAME'  => json_encode($storedNames),
        ]);

        \Log::info('✅ Stored file paths', $storedPaths);
            \Log::info('✅ Stored file names', $storedNames);


        // 5️⃣ Log success
        \Log::info('✅ PollutionSubmission.store() - Insert successful');

        return response()->json([
            'message' => 'Form submitted successfully'
        ], 201);
    }



    public function pollutionUpdate(Request $request)
    {
        // ✅ 1. Validate required fields
        $validated = $request->validate([
            'loc'     => 'required|string',
            'process' => 'required|string',
        ]);

        // ✅ 2. Try to update the record
        $affected = DB::table('pcb_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'UPDATED'    => 'YES',
            ]);

            if($validated['process'] == 'Environment Clearence')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'CATEGORY' => 'EC',
               'PROCESS' => 'Pollution Control Board'
                ]);
            }
            if($validated['process'] == 'Received CFE')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'CATEGORY' => 'CFE',
               'PROCESS' => 'Pollution Control Board'
                ]);
            }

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

    public function pcbStoreUpdt(Request $request)
    {
        // 1️⃣ Validate request
        $validated = $request->validate([
            'loc'        => 'required|string',
            'process'    => 'required|string',
            'applyDate'  => 'required|date',
            'comments'   => 'nullable|string',
            'document'   => 'nullable|array',
            'document.*' => 'file|mimes:pdf,jpg,jpeg,png',
            'doc_name'   => 'nullable|array',
        ]);

        // 2️⃣ Look for existing record
        $existing = DB::table('pcb_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->first();

        if (!$existing) {
            return response()->json([
                'message' => 'Record not found for update'
            ], 404);
        }

        // 3️⃣ Handle file uploads
        $storedPaths = json_decode($existing->DOC_PATH ?? '[]', true);
        $storedNames = json_decode($existing->DOC_NAME ?? '[]', true);

        if ($request->hasFile('document')) {
            foreach ($request->file('document') as $index => $file) {
                $name = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
                $path = $file->store('pollution_docs', 'public');

                $storedPaths[] = $path;
                $storedNames[] = $name;
            }
        }

        // 4️⃣ Update record
        DB::table('pcb_store')
            ->where('LOC', $validated['loc'])
            ->where('PROCESS', $validated['process'])
            ->update([
                'APPLY_DT'  => $validated['applyDate'],
                'COMMENTS'  => $validated['comments'],
                'DOC_PATH'  => json_encode($storedPaths),
                'DOC_NAME'  => json_encode($storedNames),
            ]);

        return response()->json([
            'message' => 'Record updated successfully'
        ]);
    }
//----------------------------------delete edit modal files/docs-------------------------
    public function deleteEditFile(Request $request) {
        $plant = $request->input('plant');
        $process = $request->input('process');
        $docPath = $request->input('docPath');
    
        // Fetch the store record
        $record = DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->first();
    
        if (!$record) {
            return response()->json(['error' => 'Record not found'], 404);
        }
    
        $paths = explode(',', $record->DOC_PATH);
        $names = explode(',', $record->DOC_NAME);
    
        // Remove the requested file
        $index = array_search($docPath, $paths);
        if ($index !== false) {
            array_splice($paths, $index, 1);
            array_splice($names, $index, 1);
        }
    
        // Save back
        DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->update([
                'DOC_PATH' => implode(',', $paths),
                'DOC_NAME' => implode(',', $names)
            ]);
    
        return response()->json(['success' => true]);
    }
    

}
