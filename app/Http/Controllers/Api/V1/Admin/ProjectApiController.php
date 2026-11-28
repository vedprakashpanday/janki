<?php
namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;
use App\Models\Company;
use App\Models\Branch;

class ProjectApiController extends Controller
{
    // Datatable ke liye data (View Permission)
    public function index()
    {
        $context = $this->getGlobalContext();
        
        if (!in_array('project_view', $context->permissions) && !$context->is_god) {
            return response()->json(['success' => false, 'message' => 'Unauthorized Access'], 403);
        }

        $query = Project::with(['company', 'branch']);

        // Data scoping by role
        if ($context->is_director) {
            $query->where('company_id', $context->company_id);
        } elseif (!$context->is_god) {
            $query->where('company_id', $context->company_id)->where('branch_id', $context->branch_id);
        }

        return response()->json(['success' => true, 'data' => $query->latest()->get()]);
    }

    // Company select karne par Branches + Head Office load karne ke liye
    public function getBranchesWithHeadOffice($company_id)
    {
        $company = Company::find($company_id);
        $branches = Branch::where('company_id', $company_id)->select('id', 'branch_name')->get();
        
        // Head Office ko branch_id null ke sath inject karna
        $headOffice = [
            'id' => null,
            'branch_name' => 'Head Office (' . ($company ? $company->company_name : '') . ')'
        ];
        
        $branches->prepend($headOffice);
        
        return response()->json(['success' => true, 'data' => $branches]);
    }

   // Add Direct / Add Request Permissions Check
    public function store(Request $request)
    {
        $context = $this->getGlobalContext();
        $perms = $context->permissions;

        $canAddDirect = in_array('project_add_direct', $perms) || $context->is_god;
        $canAddRequest = in_array('project_add_request', $perms);

        if (!$canAddDirect && !$canAddRequest) {
            return response()->json(['success' => false, 'message' => 'Unauthorized to add projects.'], 403);
        }

        $request->validate([
            'project_name' => 'required|string|max:255',
            'project_code' => 'required|string|max:100|unique:projects,project_code', // 🔥 NAYA FIELD
            'company_id'   => 'required|integer',
            'branch_id'    => 'nullable|integer'
        ]);

        $project = Project::create([
            'company_id'   => $request->company_id,
            'branch_id'    => $request->branch_id,
            'project_name' => $request->project_name,
            'project_code' => $request->project_code, // 🔥 NAYA FIELD
            'status'       => $canAddDirect ? 'active' : 'pending',
            'created_by'   => $context->profile_id
        ]);

        return response()->json(['success' => true, 'message' => 'Project Created Successfully']);
    }

   // Edit Project
    public function update(Request $request, $id)
    {
        $context = $this->getGlobalContext();
        if (!in_array('project_edit', $context->permissions) && !$context->is_god) return abort(403);

        // Validation for update (ignoring current id for unique check)
        $request->validate([
            'project_name' => 'required|string',
            'project_code' => 'required|string|unique:projects,project_code,' . $id 
        ]);
        
        Project::findOrFail($id)->update($request->only(['project_name', 'project_code', 'company_id', 'branch_id']));
        
        return response()->json(['success' => true, 'message' => 'Project Updated']);
    }

    // Approve Project
    public function approve($id)
    {
        $context = $this->getGlobalContext();
        if (!in_array('project_appr', $context->permissions) && !$context->is_god) return abort(403);

        Project::findOrFail($id)->update(['status' => 'active']);
        return response()->json(['success' => true, 'message' => 'Project Approved']);
    }

    // Reject Project
    public function reject($id)
    {
        $context = $this->getGlobalContext();
        if (!in_array('project_rej', $context->permissions) && !$context->is_god) return abort(403);

        Project::findOrFail($id)->update(['status' => 'inactive']);
        return response()->json(['success' => true, 'message' => 'Project Rejected']);
    }

    // Bulk Delete 
    public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!in_array('project_delete', $context->permissions) && !$context->is_god) return abort(403);

        Project::whereIn('id', $request->ids)->delete();
        return response()->json(['success' => true, 'message' => 'Selected projects deleted']);
    }

// Fetch single project for View/Edit
    public function show($id)
    {
        $context = $this->getGlobalContext();
        
        if (!in_array('project_view', $context->permissions) && !in_array('project_edit', $context->permissions) && !$context->is_god) {
            return response()->json(['success' => false, 'message' => 'Unauthorized Access'], 403);
        }

        $project = Project::with(['company', 'branch'])->findOrFail($id);

        if (!$context->is_god) {
            if ($context->is_director && $project->company_id != $context->company_id) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
            } elseif (!$context->is_director && ($project->company_id != $context->company_id || $project->branch_id != $context->branch_id)) {
                return response()->json(['success' => false, 'message' => 'Unauthorized Scope!'], 403);
            }
        }

        return response()->json(['success' => true, 'data' => $project]);
    }
    
    // Fetch Projects based on Branch (for Dropdowns)
   public function getProjectsByBranch(Request $request, $branch_id = null)
    {
        $query = \App\Models\Project::where('status', 'active');

        // 🔥 STRICT FILTER: Company zaroor check hogi 🔥
        if ($request->has('company_id') && $request->company_id != '') {
            $query->where('company_id', $request->company_id);
        }

        if ($branch_id === 'null' || $branch_id === null) {
            $query->whereNull('branch_id'); // Head Office
        } else {
            $query->where('branch_id', $branch_id); // Specific Branch
        }

        $projects = $query->get(['id', 'project_name']);
        return response()->json(['success' => true, 'data' => $projects]);
    }

}