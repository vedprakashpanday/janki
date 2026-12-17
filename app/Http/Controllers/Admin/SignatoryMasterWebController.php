<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Company;

class SignatoryMasterWebController extends Controller
{
    public function index()
    {
        $query = Company::where('status', 'active');
        $user = auth()->user();

        if ($user && $user->getTable() === 'directors' && !empty($user->company_id)) {
            $query->where('id', $user->company_id);
        }

        $companies = $query->get();
        return view('admin.signatory_master.index', compact('companies'));
    }
}
