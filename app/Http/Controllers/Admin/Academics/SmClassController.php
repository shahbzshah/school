<?php

namespace App\Http\Controllers\Admin\Academics;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Academics\ClassRequest;
use App\Models\ApiBaseMethod;
use App\Models\SmClass;
use App\Models\SmClassSection;
use App\Models\SmSection;
use App\Support\tableList;
use App\Support\YearCheck;
use Brian2694\Toastr\Facades\Toastr;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SmClassController extends Controller
{
    public $date;

    public function index(Request $request)
    {
        /*
         try {
         */
        $sections = branchWise(SmSection::query());
        if (moduleStatusCheck('University')) {
            $data = $sections->where('un_academic_id', getUniversityAcademicId());
        }
        else {
            $data = $sections->where('academic_id', getAcademicId());
        }

        $sections = $data->where('school_id', auth()->user()->school_id)->get();
        $classes = branchWise(SmClass::with('groupclassSections')->withCount('records')->get());

        return view('backEnd.academics.class', ['classes' => $classes, 'sections' => $sections]);
    /*
     } catch (Exception $exception) {
     Toastr::error('Operation Failed', 'Failed');
     return redirect()->back();
     }
     */
    }

    public function store(ClassRequest $request)
    {
        // DB::beginTransaction();
        try {
            $class = new SmClass();
            $class->class_name = $request->name;
            // $class->shift_id = $request->shift;
            $class->pass_mark = $request->pass_mark;
            $class->created_at = YearCheck::getYear() . '-' . date('m-d h:i:s');
            $class->created_by = auth()->user()->id;
            $class->school_id = Auth::user()->school_id;
            $class->academic_id = getAcademicId();
            if (moduleStatusCheck('Branch') || $request->filled('branch_id')) {
                $class->branch_id = $request->branch_id;
            }
            $class->save();
            $class->toArray();
            if (shiftEnable()) {
                foreach ($request->shift as $shift) {
                    foreach ($request->section as $section) {
                        $smClassSection = new SmClassSection();
                        $smClassSection->class_id = $class->id;
                        $smClassSection->shift_id = $shift;
                        $smClassSection->section_id = $section;
                        $smClassSection->created_at = YearCheck::getYear() . '-' . date('m-d h:i:s');
                        $smClassSection->school_id = Auth::user()->school_id;
                        $smClassSection->academic_id = getAcademicId();
                        if (moduleStatusCheck('Branch') || $request->filled('branch_id')) {
                            $smClassSection->branch_id = $request->branch_id;
                        }
                        $smClassSection->save();
                    }
                }
            }
            else {
                foreach ($request->section as $section) {
                    $smClassSection = new SmClassSection();
                    $smClassSection->class_id = $class->id;
                    $smClassSection->section_id = $section;
                    $smClassSection->created_at = YearCheck::getYear() . '-' . date('m-d h:i:s');
                    $smClassSection->school_id = Auth::user()->school_id;
                    $smClassSection->academic_id = getAcademicId();
                    if (moduleStatusCheck('Branch') || $request->filled('branch_id')) {
                        $smClassSection->branch_id = $request->branch_id;
                    }
                    $smClassSection->save();
                }
            }
            // DB::commit();
            Toastr::success('Operation successful', 'Success');

            return redirect()->back();

        }
        catch (Exception $e) {

            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }

    }

    public function edit(Request $request, $id)
    {
        try {
            $classById = SmClass::find($id);
            $sectionByNames = branchWise(SmClassSection::select('section_id', 'shift_id')->where('class_id', '=', $classById->id)->get());
            $sectionId = [];
            $shiftId = [];
            foreach ($sectionByNames as $sectionByName) {
                $sectionId[] = $sectionByName->section_id;
                if (shiftEnable()) {
                    $shiftId[] = $sectionByName->shift_id;
                }
            }
            // shiftId make unique
            $shiftId = array_unique($shiftId);
            $sections = branchWise(SmSection::where('active_status', '=', 1)->where('created_at', 'LIKE', '%' . $this->date . '%')->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get());

            $classes = branchWise(SmClass::where('active_status', '=', 1)->orderBy('id', 'desc')->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->withCount('records')->get());

            return view('backEnd.academics.class', compact('classById', 'classes', 'sections', 'sectionId', 'shiftId'));
        }
        catch (Exception $e) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }

    public function update(ClassRequest $classRequest)
    {
        SmClassSection::where('class_id', $classRequest->id)->delete();
        DB::beginTransaction();
        try {
            $class = SmClass::find($classRequest->id);
            $class->class_name = $classRequest->name;
            $class->pass_mark = $classRequest->pass_mark;
            if (moduleStatusCheck('Branch') || $classRequest->filled('branch_id')) {
                $class->branch_id = $classRequest->branch_id;
            }
            $class->save();
            $class->toArray();

            try {
                if (shiftEnable()) {
                    foreach ($classRequest->shift as $shift) {
                        foreach ($classRequest->section as $section) {
                            $smClassSection = new SmClassSection();
                            $smClassSection->class_id = $class->id;
                            $smClassSection->shift_id = $shift;
                            $smClassSection->section_id = $section;
                            $smClassSection->created_at = YearCheck::getYear() . '-' . date('m-d h:i:s');
                            $smClassSection->school_id = Auth::user()->school_id;
                            $smClassSection->academic_id = getAcademicId();
                            if (moduleStatusCheck('Branch') || $classRequest->filled('branch_id')) {
                                $smClassSection->branch_id = $classRequest->branch_id;
                            }
                            $smClassSection->save();
                        }
                    }
                }
                else {
                    foreach ($classRequest->section as $section) {
                        $smClassSection = new SmClassSection();
                        $smClassSection->class_id = $class->id;
                        $smClassSection->section_id = $section;
                        $smClassSection->created_at = YearCheck::getYear() . '-' . date('m-d h:i:s');
                        $smClassSection->school_id = Auth::user()->school_id;
                        $smClassSection->academic_id = getAcademicId();
                        if (moduleStatusCheck('Branch') || $classRequest->filled('branch_id')) {
                            $smClassSection->branch_id = $classRequest->branch_id;
                        }
                        $smClassSection->save();
                    }
                }
                DB::commit();
                if (ApiBaseMethod::checkUrl($classRequest->fullUrl())) {
                    return ApiBaseMethod::sendResponse(null, 'Class has been updated successfully');
                }
                Toastr::success('Operation successful', 'Success');

                return redirect('class');
            }
            catch (Exception $e) {
                DB::rollBack();
            }
        }
        catch (Exception $exception) {
            DB::rollBack();
        }
        if (ApiBaseMethod::checkUrl($classRequest->fullUrl())) {
            return ApiBaseMethod::sendError('Something went wrong, please try again.');
        }
        Toastr::error('Operation Failed', 'Failed');

        return redirect()->back();
    }

    public function delete(Request $request, $id)
    {
        try {
            $tables = tableList::getTableList('class_id', $id);

            // Class sections and chat groups are owned by the class and are
            // removed together with it. Other references must still block
            // deletion. Do not compare the complete formatted string because
            // tableList omits entries that have no rows.
            $referencedTables = collect(explode(',', (string) $tables))
                ->map(fn ($table) => strtolower(trim($table)))
                ->filter()
                ->values();
            $deletableReferences = collect(['class sections', 'chat groups']);
            $blockingTables = $referencedTables->reject(
                fn ($table) => $deletableReferences->contains($table)
            );

            if ($blockingTables->isEmpty()) {
                $class = SmClass::query()->find($id);
                if (! $class) {
                    Toastr::error('Class not found', 'Failed');

                    return redirect()->back();
                }

                DB::beginTransaction();
                SmClassSection::query()
                    ->where('class_id', $class->id)
                    ->where('school_id', $class->school_id)
                    ->where('academic_id', $class->academic_id)
                    ->delete();
                if (
                    DB::getSchemaBuilder()->hasTable('chat_groups')
                    && DB::getSchemaBuilder()->hasColumn('chat_groups', 'class_id')
                ) {
                    DB::table('chat_groups')->where('class_id', $class->id)->delete();
                }
                $section = $class->delete();
                DB::commit();
                if (ApiBaseMethod::checkUrl($request->fullUrl())) {
                    if ($section) {
                        return ApiBaseMethod::sendResponse(null, 'Class has been deleted successfully');
                    }

                    return ApiBaseMethod::sendError('Something went wrong, please try again.');
                }
                Toastr::success('Operation successful', 'Success');

                return redirect('class');
            }
            $msg = 'This data already used in  : ' . $blockingTables->implode(', ').', Please remove those data first';
            Toastr::error($msg, 'Failed');

            return redirect()->back();
        }
        catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }
}
