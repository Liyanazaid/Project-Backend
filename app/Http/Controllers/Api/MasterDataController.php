<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\DocumentCategory;
use Illuminate\Http\Request;

class MasterDataController extends Controller
{
    public function departments(){
        return response()->json(['data'=> Department::all()],200);
    }

    public function categories(){
        return response()->json(['data' => DocumentCategory::all()], 200);
    }
}
