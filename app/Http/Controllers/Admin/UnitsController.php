<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product_units;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class UnitsController extends Controller
{
    public function create($enc_id = null)
    {
        if (!empty($enc_id)) {
            $id = Crypt::decryptString($enc_id);

            $units= Product_units::where('id', $id)->first();
            $data['unit']=$units;
            $data['title'] = "Update Units";
        } else {
            $data['title'] = "Adding Units";
        }
        return view('admin.add_unit', $data);
    }

    public function store(Request $request)
    {

        $rules=[];
        $rules=[
            'name'=>'required',
            'short_name'=>'required',
            'status'=>'required',
        ];

        $validate=Validator::make($request->all(), $rules);
        if($validate->fails()){
            $errors = [];
            foreach($validate->errors()->toArray() as $field => $message){
                $errors [$field]=$message[0];
            }
            return response()->json(["status" => "error", "errors" => $errors, "message" => 'Required All Field.']);
        }

        $data = [
            "name" => $request->input('name'),
            "short_name" => $request->input('short_name'),
            "status" => $request->input('status')
        ];

        if (empty($request->input('id'))) {
            // if id null its means comming data for add
            $setData =Product_units::create($data);
            if ($setData) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Unit Added.'
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unit Not Added.'
                ]);
            }
        } else {
            // update
            $id = $request->input('id');
            $updateData =Product_units::where('id',$id)->update($data);
            if ($updateData) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Unit Updated.'
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Unit Not Updated.'
                ]);
            }
        }
    }

    public function index()
    {
        $units =Product_units::get();
        foreach($units as $unit){
            $unit->enc_id=Crypt::encryptString((string) $unit->id);
        }
        return view('admin.view_unit', compact('units'));
    }

    public function delete($enc_id)
    {
        $id =Crypt::decryptString($enc_id);

        $delete =Product_units::where('id',$id)->delete();
        // var_dump($delete);
        // die();
        if ($delete) {
            return response()->json([
                'status' => 'success',
                'message' => 'Unit Deleted.'
            ]);
        } else {
            return response()->json([
                'status' => 'error',
                'message' => 'Unit Not Deleted.'
            ]);
        }
    }
}
