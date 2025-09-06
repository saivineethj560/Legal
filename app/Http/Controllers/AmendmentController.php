<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Log;


class AmendmentController extends Controller
{
    //------------------get amend plants ------------
    public function getamnd_Plants(Request $request)
    {
        $process = $request->query('process');
        $plants = DB::table('amendments')
                    ->select('loc')
                    ->where('PROCESS', $process)
                    ->distinct()
                    ->get();

        return response()->json($plants);
    }
    //-----------get categories against the plant------------
    public function getCategoriesForPlant($plant)
    {
        return DB::table('amendments')
                ->where('LOC', $plant)
                ->select('CATEGORY')
                ->distinct()
                ->get();
    }


    public function store(Request $request)
    {
        $request->validate([
            'plant'    => 'required|string',
            'process'  => 'required|string',
            'category' => 'nullable|string', // not always required
        ]);

        if ($request->process === "Pollution Control Board") {
            // ✅ Pollution → update using plant + process + category
            DB::table('amendments')
                ->where('LOC', $request->plant)
                ->where('PROCESS', $request->process)
                ->where('CATEGORY', $request->category)
                ->update(['STATUS' => 'created']);
        } elseif ($request->process === "Airport Authority") {
            // ✅ Airport → update using only plant + process
            DB::table('amendments')
                ->where('LOC', $request->plant)
                ->where('PROCESS', $request->process)
                ->update(['STATUS' => 'created']);
        } else {
            return response()->json(['message' => 'Unsupported process'], 400);
        }

        return response()->json(['message' => 'Status updated to created']);
    }

   public function check($loc, $process)
    {
        // ⚡ Clean up the inputs
        $loc = trim($loc);
        $process = trim(strtolower($process));

        // Query amendments table
        $results = DB::table('amendments')
            ->where('LOC', $loc)
            ->whereRaw('LOWER(TRIM(PROCESS)) = ?', [$process])
            ->select('*')
            ->get();

        // Return JSON with processes and categories
        return response()->json([
            'data' => $results
        ]);
    }

    public function getAmendmentData($loc, $process)
    {
        $data = DB::table('pcb_store')
                ->where('LOC', $loc)
                ->where('PROCESS', $process)
                ->first();

        return response()->json($data);
    }
    public function submitAmendmentEC(Request $request)
    {
        // 1️⃣ Log incoming data
        \Log::info('📥 EC Amendment - Request Data', $request->all());
    
        // 2️⃣ Validate input
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'nullable|date',
            'amendDate'     => 'nullable|date',
            'comments'      => 'nullable|string',
            'document'      => 'required|array',
            'document.*'    => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'doc_name'      => 'required|array',
            'doc_name.*'    => 'string',
        ]);
    
        // 3️⃣ Upload files
        $storedPaths = [];
        $storedNames = [];
    
        foreach ($request->file('document') as $index => $file) {
            $path = $file->store('pollution_docs', 'public');
            $storedPaths[] = $path;
            $storedNames[] = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
        }
    
        // 4️⃣ Insert into pcb_store
        DB::table('pcb_store')->insert([
            'LOC'               => $validated['loc'],
            'PROCESS'           => $validated['process'],
            'APPLY_DT'          => $validated['applyDate'] ?? null,
            'EC_AMEND_DATE'          => $validated['amendDate'] ?? now(),
            'EC_AMEND_COMMENTS' => $validated['comments'] ?? '',
            'EC_AMEND_DOC_PATH' => json_encode($storedPaths),
            'EC_AMEND_DOC_NAME' => json_encode($storedNames),
            'CREATE_DT'        => now(),
        ]);
    
        // 5️⃣ Logging
        \Log::info('✅ EC Amendment Inserted Successfully');
        \Log::info('📁 Paths:', $storedPaths);
        \Log::info('📎 Names:', $storedNames);
    
        return response()->json([
            'message' => 'EC Amendment submitted successfully'
        ], 201);
    }
    
    public function updtAmendmentEC(Request $request)
    {
        $loc = $request->loc;
        $process = $request->process;

        $record = DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->first();

        $docPaths = json_decode($record->EC_AMEND_DOC_PATH ?? '[]', true);
        $docNames = json_decode($record->EC_AMEND_DOC_NAME ?? '[]', true);
        $existingComments = $record->EC_AMEND_COMMENTS ?? '';

        if ($request->hasFile('document')) {
            foreach ($request->file('document') as $index => $file) {
                $path = $file->store('pollution_docs', 'public');
                $docPaths[] = $path;
                $docNames[] = $request->doc_name[$index] ?? basename($path);
            }
        }

        // Append comments
        $newComment = trim($request->comments);
        $combinedComments = $existingComments;
        if ($newComment) {
            $combinedComments .= ($existingComments ? "\n---" : '') . $newComment;
        }

        DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->update([
                'EC_AMEND_DATE' => $request->amendDate,
                'EC_AMEND_DOC_PATH' => json_encode($docPaths),
                'EC_AMEND_DOC_NAME' => json_encode($docNames),
                'EC_AMEND_COMMENTS' => $combinedComments,
                'EC_AMEND_UPDATED' => now(),
            ]);

        return response()->json(['message' => 'Amendment updated successfully']);
    }

    public function submitAmendmentCFE(Request $request)
    {
        // 1️⃣ Log incoming data
        \Log::info('📥 CFE Amendment - Request Data', $request->all());
    
        // 2️⃣ Validate input
        $validated = $request->validate([
            'loc'           => 'required|string',
            'process'       => 'required|string',
            'applyDate'     => 'nullable|date',
            'amendDate'     => 'nullable|date',
            'comments'      => 'nullable|string',
            'document'      => 'required|array',
            'document.*'    => 'file|mimes:pdf,jpg,png,doc,docx|max:20240',
            'doc_name'      => 'required|array',
            'doc_name.*'    => 'string',
        ]);
    
        // 3️⃣ Upload files
        $storedPaths = [];
        $storedNames = [];
    
        foreach ($request->file('document') as $index => $file) {
            $path = $file->store('pollution_docs', 'public');
            $storedPaths[] = $path;
            $storedNames[] = $request->input('doc_name')[$index] ?? $file->getClientOriginalName();
        }
    
        // 4️⃣ Insert into pcb_store
        DB::table('pcb_store')->insert([
            'LOC'               => $validated['loc'],
            'PROCESS'           => $validated['process'],
            'APPLY_DT'          => $validated['applyDate'] ?? null,
            'CFE_AMEND_DATE'          => $validated['amendDate'] ?? now(),
            'CFE_AMEND_COMMENTS' => $validated['comments'] ?? '',
            'CFE_AMEND_DOC_PATH' => json_encode($storedPaths),
            'CFE_AMEND_DOC_NAME' => json_encode($storedNames),
            'CREATE_DT'        => now(),
        ]);
    
        // 5️⃣ Logging
        \Log::info('✅ CFE Amendment Inserted Successfully');
        \Log::info('📁 Paths:', $storedPaths);
        \Log::info('📎 Names:', $storedNames);
    
        return response()->json([
            'message' => 'CFE Amendment submitted successfully'
        ], 201);
    }

    public function updtAmendmentCFE(Request $request)
    {
        $loc = $request->loc;
        $process = $request->process;

        $record = DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->first();

        $docPaths = json_decode($record->CFE_AMEND_DOC_PATH ?? '[]', true);
        $docNames = json_decode($record->CFE_AMEND_DOC_NAME ?? '[]', true);
        $existingComments = $record->CFE_AMEND_COMMENTS ?? '';

        if ($request->hasFile('document')) {
            foreach ($request->file('document') as $index => $file) {
                $path = $file->store('pollution_docs', 'public');
                $docPaths[] = $path;
                $docNames[] = $request->doc_name[$index] ?? basename($path);
            }
        }

        // Append comments
        $newComment = trim($request->comments);
        $combinedComments = $existingComments;
        if ($newComment) {
            $combinedComments .= ($existingComments ? "\n---" : '') . $newComment;
        }

        DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->update([
                'CFE_AMEND_DATE' => $request->amendDate,
                'CFE_AMEND_DOC_PATH' => json_encode($docPaths),
                'CFE_AMEND_DOC_NAME' => json_encode($docNames),
                'CFE_AMEND_COMMENTS' => $combinedComments,
                'CFE_AMEND_UPDATED' => now(),
            ]);

        return response()->json(['message' => 'Amendment updated successfully']);
    }

    

    public function amend_updt_ec(Request $request)
    {
        $validated = $request->validate([
            'loc' => 'required|string',
            'process' => 'required|string',
            // 'applyDate' => 'required|date',
            // 'documentPath' => 'required|string', // assuming it's a JSON string or single string
            // 'comments' => 'nullable|string',
        ]);

        $loc = $validated['loc'];
        $process = $validated['process'];

        $updated = DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->update([
                
                'EC_AMEND_STATUS' => 'YES',
            ]);

            if($validated['process'] == 'Received CFE')
            {
                DB::table('amendments')->insert([
               'LOC' => $request->loc,
               'CATEGORY' => 'CFE',
               'PROCESS' => 'Pollution Control Board'
                ]);
            }

        if ($updated) {
            return response()->json(['message' => 'Amendment update recorded.']);
        } else {
            return response()->json(['message' => 'No matching record found.'], 404);
        }
    }

    public function amend_updt_cfe(Request $request)
    {
        $validated = $request->validate([
            'loc' => 'required|string',
            'process' => 'required|string',
        ]);

        $loc = $validated['loc'];
        $process = $validated['process'];

        $updated = DB::table('pcb_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->update([
                'CFE_AMEND_STATUS' => 'YES',
            ]);

        if ($updated) {
            return response()->json(['message' => 'Amendment update recorded.']);
        } else {
            return response()->json(['message' => 'No matching record found.'], 404);
        }
    }

    public function deleteAmendmentFile(Request $request) {
        $plant = $request->input('plant');
        $process = $request->input('process');
        $category = $request->input('category');
        $docPath = $request->input('docPath');
    
        // Find record
        $record = DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->first();
    
        if (!$record) {
            return response()->json(['error' => 'Not found'], 404);
        }
    
        $docPaths = json_decode($record->{$category . '_AMEND_DOC_PATH'}, true) ?? [];
        $docNames = json_decode($record->{$category . '_AMEND_DOC_NAME'}, true) ?? [];
    
        // Remove doc
        $index = array_search($docPath, $docPaths);
        if ($index !== false) {
            array_splice($docPaths, $index, 1);
            array_splice($docNames, $index, 1);
        }
    
        DB::table('pcb_store')
            ->where('LOC', $plant)
            ->where('PROCESS', $process)
            ->update([
                $category . '_AMEND_DOC_PATH' => json_encode($docPaths),
                $category . '_AMEND_DOC_NAME' => json_encode($docNames),
            ]);
    
        return response()->json(['success' => true]);
    }

    //----------------airport amendment---------------------------------//
    public function updtAirportAmendment(Request $request)
    {
        // --- 1. VALIDATION ---
        // Added totalPrjArea and noOfNocs to validation.
        $validated = $request->validate([
            'loc' => 'required|string',
            'process' => 'required|string',
            'amendmentDate' => 'required|date',
            'totalPrjArea' => 'required|numeric',
            'noOfNocs' => 'required|integer',
            'reason' => 'nullable|string',
            'link_docs.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096', // Increased max size
            'land_docs.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
            'oth_docs.*' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:4096',
        ]);
    
        $loc = $validated['loc'];
        $process = $validated['process'];
    
        // --- 2. FIND THE RECORD ---
        $record = DB::table('airport_store')
            ->where('LOC', $loc)
            ->where('PROCESS', $process)
            ->first();
    
        if (!$record) {
            Log::error("Attempted to update a non-existent airport record.", ['loc' => $loc, 'process' => $process]);
            return response()->json(['message' => 'Record not found.'], 404);
        }
    
        // --- 3. PROCESS EACH DOCUMENT TYPE SEPARATELY (Critical Fix) ---
    
        // Load existing LINK documents and append new ones
        $linkDocPaths = json_decode($record->AMEND_LINK_DOC_PATH ?? '[]', true);
        $linkDocNames = json_decode($record->AMEND_LINK_DOC_NAME ?? '[]', true);
        if ($request->hasFile('link_docs')) {
            foreach ($request->file('link_docs') as $file) {
                $path = $file->store('airport_docs', 'public');
                $linkDocPaths[] = $path;
                $linkDocNames[] = $file->getClientOriginalName();
            }
        }
    
        // Load existing LAND documents and append new ones
        $landDocPaths = json_decode($record->AMEND_LAND_DOC_PATH ?? '[]', true);
        $landDocNames = json_decode($record->AMEND_LAND_DOC_NAME ?? '[]', true);
        if ($request->hasFile('land_docs')) {
            foreach ($request->file('land_docs') as $file) {
                $path = $file->store('airport_docs', 'public');
                $landDocPaths[] = $path;
                $landDocNames[] = $file->getClientOriginalName();
            }
        }
        
        // Load existing OTHER documents and append new ones
        $othDocPaths = json_decode($record->AMEND_OTH_DOC_PATH ?? '[]', true);
        $othDocNames = json_decode($record->AMEND_OTH_DOC_NAME ?? '[]', true);
        if ($request->hasFile('oth_docs')) {
            foreach ($request->file('oth_docs') as $file) {
                $path = $file->store('airport_docs', 'public');
                $othDocPaths[] = $path;
                $othDocNames[] = $file->getClientOriginalName();
            }
        }
    
        // --- 4. PROCESS COMMENTS ---
        $existingComments = $record->AMEND_COMMENTS ?? '';
        $newComment = trim($validated['reason']);
        $combinedComments = $existingComments;
        if ($newComment) {
            $combinedComments .= ($existingComments ? "\n---" : '') . $newComment;
        }
    
        // --- 5. UPDATE THE DATABASE ---
        // Now saves each document array to its respective column and adds project area/NOCs.
        try {
            DB::table('airport_store')
                ->where('LOC', $loc)
                ->where('PROCESS', $process)
                ->update([
                    'AMEND_DATE' => $validated['amendmentDate'],
                    'AMEND_COMMENTS' => $combinedComments,
    
                    // Save project area and NOCs correctly
                    'AMEND_TOTAL_PRJ_AREA' => $validated['totalPrjArea'],
                    'AMEND_NO_OF_NOCS' => $validated['noOfNocs'],
    
                    // Save each document type to its dedicated columns
                    'AMEND_LINK_DOC_PATH' => json_encode($linkDocPaths),
                    'AMEND_LINK_DOC_NAME' => json_encode($linkDocNames),
                    'AMEND_LAND_DOC_PATH' => json_encode($landDocPaths),
                    'AMEND_LAND_DOC_NAME' => json_encode($landDocNames),
                    'AMEND_OTH_DOC_PATH' => json_encode($othDocPaths),
                    'AMEND_OTH_DOC_NAME' => json_encode($othDocNames),
                    
                    'AMEND_UPDATED' => now()
                ]);
        } catch (\Exception $e) {
            Log::error("Failed to update airport amendment.", ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Database update failed.'], 500);
        }
    
        return response()->json(['message' => 'Amendment updated successfully']);
    }
    
}
