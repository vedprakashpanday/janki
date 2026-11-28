<?php
namespace App\View\Components;

use Illuminate\View\Component;
use App\Models\Company;

class PrintHeader extends Component
{
    public $company;
    public $branch;
    public $topCompany; // H.O ke liye sabse top wali company
    public $boAddress;  // B.O me dikhane ke liye address

    public function __construct($company = null, $branch = null)
    {
        $this->company = $company;
        $this->branch = $branch;

        // Ek final safety net (Agar galti se controller ne company na bheji ho)
        if (!$this->company) {
            $user = auth()->user();
            $this->company = Company::find($user->company_id ?? 1);
        }

        // 🔥 CHAIN WISE LOGIC START 🔥
        $this->topCompany = $this->company;

        // 1. Find Top-Most Parent Company (For H.O.)
        if ($this->topCompany) {
            // Jab tak parent_id milta rahega, chain upar jati rahegi
            while ($this->topCompany->parent_id) {
                $parent = Company::find($this->topCompany->parent_id);
                if ($parent) {
                    $this->topCompany = $parent;
                } else {
                    break; // Safety break
                }
            }
        }

        // 2. Set B.O. (Branch Office) Address
        if ($this->branch) {
            // Case 1: Branch id null nahi hai -> B.O. me branch ka address
            $this->boAddress = $this->branch->branch_location;
        } elseif ($this->company && $this->topCompany && $this->company->id !== $this->topCompany->id) {
            // Case 2: Branch id null hai, lekin parent_id hai (child company hai) -> B.O. me isi company ka address
            $this->boAddress = $this->company->address;
        } else {
            // Case 3: Branch id null hai aur parent_id bhi null hai (Top company hi hai) -> No B.O.
            $this->boAddress = null;
        }
    }

    public function render()
    {
        return view('components.print-header');
    }
}