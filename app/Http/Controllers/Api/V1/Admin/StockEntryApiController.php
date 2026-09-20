<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Stock;
use App\Models\StockCategory;
use App\Models\StockType;
use App\Models\StockBrand;
use App\Models\StockPurchaseStore;
use App\Services\MediaConverterService;

class StockEntryApiController extends Controller
{
    private function getPermissions() {
        $context = $this->getGlobalContext();
        $isAdmin = $context->is_god || (isset($context->is_admin) && $context->is_admin);

        return [
            'can_add_direct'  => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_add_direct', $context->permissions)),
            'can_add_request' => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_add_request', $context->permissions)),
            'can_edit'        => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_edit', $context->permissions)),
            'can_delete'      => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_delete', $context->permissions)),
            'can_appr'        => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_appr', $context->permissions)),
            'can_rej'         => $isAdmin || (is_array($context->permissions) && in_array('stock_daily_rej', $context->permissions)),
        ];
    }

    // ==========================================
    // 🟢 DEPENDENCY / DROPDOWN FETCH APIs
    // ==========================================
    public function getActiveEmployees(Request $request) {
        // 🔥 FIX: Ab sirf selected company aur branch ke employees aayenge
        $query = DB::table('adm_regist')->where('emp_status', 'active');

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->company_id);
        }
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $employees = $query->select('id', 'full_name', 'member_id')->get();
        return response()->json(['status' => 'success', 'data' => $employees]);
    }

    public function getStores() {
        $stores = StockPurchaseStore::where('status', 'active')->get(['id', 'name', 'address']);
        return response()->json(['status' => 'success', 'data' => $stores]);
    }

    public function getTypes($categoryId) {
        $types = StockType::where('category_id', $categoryId)->where('status', 'active')->get(['id', 'name']);
        return response()->json(['status' => 'success', 'data' => $types]);
    }

    public function getTypeDependencies($typeId) {
        $brands = StockBrand::where('type_id', $typeId)->where('status', 'active')->get(['id', 'name']);
        
        $type = StockType::with(['attributes' => function($q) {
            $q->where('status', 'active')->with('options');
        }])->find($typeId);

        return response()->json([
            'status' => 'success',
            'brands' => $brands,
            'attributes' => $type ? $type->attributes : []
        ]);
    }

    // ==========================================
    // 🟢 "ADD ON THE FLY" APIs (Chote Buttons)
    // ==========================================
    public function quickAddStore(Request $request) {
        $store = StockPurchaseStore::create(['name' => $request->name, 'address' => $request->address, 'status' => 'active']);
        return response()->json(['status' => 'success', 'data' => $store]);
    }

    public function quickAddCategory(Request $request) {
        $cat = StockCategory::create(['name' => $request->name, 'status' => 'active']);
        return response()->json(['status' => 'success', 'data' => $cat]);
    }

    public function quickAddType(Request $request) {
        $type = StockType::create(['category_id' => $request->category_id, 'name' => $request->name, 'status' => 'active']);
        return response()->json(['status' => 'success', 'data' => $type]);
    }

    public function quickAddBrand(Request $request) {
        $brand = StockBrand::create(['type_id' => $request->type_id, 'name' => $request->name, 'status' => 'active']);
        return response()->json(['status' => 'success', 'data' => $brand]);
    }

    // ==========================================
    // 🟢 MAIN ENTRY CRUD LOGIC
    // ==========================================
    public function storeStockEntry(Request $request)
    {
        $perms = $this->getPermissions();
        if (!$perms['can_add_direct'] && !$perms['can_add_request']) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized! You cannot add stock.'], 403);
        }

        $finalStatus = $perms['can_add_direct'] ? 'active' : 'pending';

        $context = $this->getGlobalContext();
        $user = auth()->user();
        
        // 🔥 CREATED BY LOGIC 🔥
        $createdBy = null;
        if ($context->is_employee) {
            $createdBy = $user->member_id ?? 'EMP-'.$user->id; // Employee hai to member_id
        } else {
            $createdBy = $user->email ?? 'Admin'; // Admin/God hai to Email
        }

        DB::beginTransaction();
        try {
          // 🔥 Multiple Images Upload using custom MediaConverterService
            $imagesArray = [];
            if ($request->hasFile('images')) {
                $mediaService = new MediaConverterService();
                foreach ($request->file('images') as $file) {
                    $media = $mediaService->uploadAndConvert($file);
                    $imagesArray[] = $media->file_path; 
                }
            }

            $stock = Stock::create([
                'company_id' => $request->company_id,
                'branch_id' => $request->branch_id ?: null,
                'purchase_store_id' => $request->purchase_store_id ?: null,
                'category_id' => $request->category_id,
                'type_id' => $request->type_id ?: null,
                'brand_id' => $request->brand_id ?: null,
                'incharge_id' => $request->incharge_id,
                'created_by' => $createdBy,
                'item_name' => $request->item_name, 
                'model_number' => $request->model_number, 
                'serial_number' => $request->serial_number,
                'imei1' => $request->imei1,               
                'imei2' => $request->imei2,               
                
                'images' => !empty($imagesArray) ? json_encode($imagesArray) : null, // Naya Multiple Images Column
                'warranty_months' => $request->warranty_months ?? 0,
                'condition' => $request->condition ?? 'New',
                'purchase_date' => $request->purchase_date,
                'entry_date' => date('Y-m-d'), 
                'price' => $request->price ?? 0,
                'paid_price' => $request->paid_price ?? 0, // Naya Field
                'total_quantity' => $request->total_quantity,
                'lost_quantity' => 0,
                'remarks' => $request->remarks,
                'status' => $finalStatus 
            ]);

         // 🔥 Save Dynamic Specifications (Tags & Selections) 🔥
            if ($request->has('attributes')) {
                $attrValues = [];
                
                foreach ($request->input('attributes') as $attrId => $submittedValue) {
                    if (!empty(trim($submittedValue))) {
                        $optionId = null;
                        
                        // Check if submitted value is an ID (Numeric)
                        if (is_numeric($submittedValue)) {
                            $existingOption = \App\Models\StockAttributeOption::find($submittedValue);
                            if ($existingOption) {
                                $optionId = $existingOption->id;
                            }
                        }

                        // Agar ID nahi hai (Yani user ne NAYA text type kiya hai)
                        if (!$optionId) {
                            $newOption = \App\Models\StockAttributeOption::firstOrCreate([
                                'attribute_id' => $attrId,
                                'value' => trim($submittedValue)
                            ]);
                            $optionId = $newOption->id;
                        }

                        $attrValues[] = [
                            'stock_id' => $stock->id, // Jo naya stock create hua hai uski ID
                            'attribute_id' => $attrId,
                            'attribute_option_id' => $optionId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
                
                // Insert into Database
                if (count($attrValues) > 0) {
                    \DB::table('stock_attribute_values')->insert($attrValues);
                }
            }
            

            DB::commit();
            return response()->json([
                'status' => 'success', 
                'message' => $finalStatus === 'active' ? 'Stock Entry Saved Directly!' : 'Stock Entry Request Sent!'
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['status' => 'error', 'message' => 'Failed to save: ' . $e->getMessage()], 500);
        }
    }

   public function updateStockEntry(Request $request, $id)
    {
        $perms = $this->getPermissions();
        if (!$perms['can_edit']) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);

        $stock = Stock::findOrFail($id);
        
        // 🔥 Naya Image Logic: Purani retained images + Nayi uploaded images
        $retainedImages = $request->retained_images ? json_decode($request->retained_images, true) : [];
        $imagesArray = $retainedImages;

        if ($request->hasFile('images')) {
            $mediaService = new MediaConverterService();
            foreach ($request->file('images') as $file) {
                $media = $mediaService->uploadAndConvert($file);
                $imagesArray[] = $media->file_path;
            }
        }

        // 🔥 Ab saare dropdown fields bhi update honge
        $stock->update([
            'company_id' => $request->company_id,
            'branch_id' => $request->branch_id ?: null,
            'incharge_id' => $request->incharge_id,
            'purchase_date' => $request->purchase_date,
            'purchase_store_id' => $request->purchase_store_id ?: null,
            'category_id' => $request->category_id,
            'type_id' => $request->type_id ?: null,
            'brand_id' => $request->brand_id ?: null,
            
            'item_name' => $request->item_name,
            'model_number' => $request->model_number, 
            'serial_number' => $request->serial_number,
            'imei1' => $request->imei1,               
            'imei2' => $request->imei2,               
            'price' => $request->price ?? 0,
            'paid_price' => $request->paid_price ?? 0,
            'total_quantity' => $request->total_quantity,
            'remarks' => $request->remarks,
            'images' => !empty($imagesArray) ? json_encode($imagesArray) : null,
            'warranty_months' => $request->warranty_months ?? 0,
            'condition' => $request->condition ?? 'New',
        ]);
        
        return response()->json(['status' => 'success', 'message' => 'Entry updated successfully!']);
    }

    public function getTodayEntries(Request $request)
    {
        $context = $this->getGlobalContext();
        // Purani line ko isse replace karein
        $query = Stock::with(['category', 'type', 'brand', 'purchaseStore', 'incharge', 'attributeValues'])->whereDate('entry_date', date('Y-m-d'))->latest();

        if (!$context->is_god && !$context->is_director) {
            $query->where('company_id', $context->company_id);
        }

        $totalData = $query->count();
        if ($request->has('length') && $request->input('length') != -1) {
            $query->offset($request->input('start', 0))->limit($request->input('length', 10));
        }

        return response()->json([
            "draw" => intval($request->input('draw')),
            "recordsTotal" => $totalData,
            "recordsFiltered" => $totalData,
            "data" => $query->get(),
            "permissions" => $this->getPermissions()
        ]);
    }

    public function updateStatus(Request $request, $id)
    {
        $perms = $this->getPermissions();
        $action = $request->action; 
        
        if ($action === 'approve' && !$perms['can_appr']) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        if ($action === 'reject' && !$perms['can_rej']) return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);

        $status = ($action === 'approve') ? 'active' : 'inactive';
        Stock::findOrFail($id)->update(['status' => $status]);
        
        return response()->json(['status' => 'success', 'message' => 'Entry marked as ' . strtoupper($status)]);
    }

  public function bulkDelete(Request $request)
    {
        $context = $this->getGlobalContext();
        if (!$context->is_god && !in_array('stock_delete', $context->permissions)) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized!'], 403);
        }

        $ids = $request->ids;
        if (empty($ids)) return response()->json(['status' => 'error', 'message' => 'No items selected!'], 400);

        // 🔥 Find all stocks and unlink their images before deleting 🔥
        $stocks = Stock::whereIn('id', $ids)->get();
        foreach ($stocks as $stock) {
            if (!empty($stock->images)) {
                $images = json_decode($stock->images, true);
                if (is_array($images)) {
                    foreach ($images as $img) {
                        $imagePath = public_path($img);
                        if (file_exists($imagePath)) {
                            unlink($imagePath);
                        }
                    }
                }
            }
        }

        // Ab database se records hata do
        Stock::whereIn('id', $ids)->delete();
        return response()->json(['status' => 'success', 'message' => 'Selected stocks & images deleted successfully!']);
    }
}