<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BranchController extends Controller
{
    public function index(Request $request)
    {
        $query = Branch::query();
        
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }
        
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        
        $branches = $request->has('all') 
            ? $query->get()
            : $query->paginate(15);
        
        return response()->json($branches);
    }
    
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:10|unique:branches,code',
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $branch = Branch::create($request->all());
        
        return response()->json([
            'message' => 'Branch created successfully',
            'data' => $branch
        ], 201);
    }
    
    public function show(Branch $branch)
    {
        return response()->json($branch);
    }
    
    public function update(Request $request, Branch $branch)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:10|unique:branches,code,' . $branch->id,
            'name' => 'required|string|max:255',
            'address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'is_active' => 'boolean',
        ]);
        
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        
        $branch->update($request->all());
        
        return response()->json([
            'message' => 'Branch updated successfully',
            'data' => $branch
        ]);
    }
    
    public function destroy(Branch $branch)
    {
        // Check if branch has associated data
        if ($branch->users()->count() > 0) {
            return response()->json([
                'message' => 'Cannot delete branch with associated users'
            ], 422);
        }
        
        $branch->delete();
        
        return response()->json([
            'message' => 'Branch deleted successfully'
        ]);
    }
}
