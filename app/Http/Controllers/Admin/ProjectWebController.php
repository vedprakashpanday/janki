<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Project;

class ProjectWebController extends Controller
{
    public function index()
    {
        $context = $this->getGlobalContext();
        // UI render hone do, buttons JS se hide/show honge
        return view('admin.projects.index', compact('context'));
    }

    public function print(Request $request)
    {
        $context = $this->getGlobalContext();
        
        // 🛑 Fix: Context null hone par crash hone se bachayega
        if ($context !== null) {
            if (!in_array('project_print', $context->permissions) && !$context->is_god) {
                abort(403, 'Unauthorized access');
            }
        }

        $projects = Project::with(['company', 'branch'])->latest()->get();
        
        // Print header ke liye pehli company/branch pass kar rahe hain
        $company = $projects->first()->company ?? null;
        $branch = $projects->first()->branch ?? null;

        return view('admin.projects.print', compact('projects', 'company', 'branch'));
    }
}