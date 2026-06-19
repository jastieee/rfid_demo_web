<?php

namespace App\Http\Controllers;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PersonController extends Controller
{
    public function index()
    {
        return response()->json(Person::orderBy('full_name')->get());
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'epc_tag' => 'required|string|max:100|unique:people,epc_tag',
            'employee_no' => 'nullable|string|max:50|unique:people,employee_no',
            'full_name' => 'required|string|max:150',
            'department' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive',
        ]);

        if ($validator->fails()) return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);

        return response()->json(['status' => 'created', 'data' => Person::create($request->only(['epc_tag','employee_no','full_name','department','status']))], 201);
    }

    public function update(Request $request, $id)
    {
        $person = Person::findOrFail($id);
        $validator = Validator::make($request->all(), [
            'epc_tag' => 'sometimes|string|max:100|unique:people,epc_tag,' . $id,
            'employee_no' => 'nullable|string|max:50|unique:people,employee_no,' . $id,
            'full_name' => 'sometimes|string|max:150',
            'department' => 'nullable|string|max:100',
            'status' => 'nullable|in:Active,Inactive',
        ]);

        if ($validator->fails()) return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        $person->update($request->only(['epc_tag','employee_no','full_name','department','status']));
        return response()->json(['status' => 'updated', 'data' => $person]);
    }

    public function destroy($id)
    {
        Person::findOrFail($id)->delete();
        return response()->json(['status' => 'deleted']);
    }
}
