<?php

namespace App\Http\Controllers\Admin\SystemSettings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\GeneralSettings\SmAcademicYearRequest;
use App\Models\ApiBaseMethod;
use App\Models\SmAcademicYear;
use App\Models\SmClass;
use App\Models\SmClassSection;
use App\Models\SmGeneralSettings;
use App\Models\SmSection;
use App\Models\Shift;
use App\Scopes\AcademicSchoolScope;
use App\Scopes\ActiveStatusSchoolScope;
use App\Scopes\StatusAcademicSchoolScope;
use Brian2694\Toastr\Facades\Toastr;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SmAcademicYearController extends Controller
{
    public function index(Request $request)
    {

        $academic_years = SmAcademicYear::active()->orderBy('year', 'ASC')->where('school_id', Auth::user()->school_id)->get();
        if (ApiBaseMethod::checkUrl($request->fullUrl())) {
            return ApiBaseMethod::sendResponse($academic_years, null);
        }

        return view('backEnd.systemSettings.academic_year', ['academic_years' => $academic_years]);

    }

    public function store(SmAcademicYearRequest $smAcademicYearRequest)
    {
        $yr = SmAcademicYear::orderBy('id', 'desc')->where('school_id', Auth::user()->school_id)->first();
        $created_year = $smAcademicYearRequest->starting_date;
        DB::beginTransaction();
        $smAcademicYear = new SmAcademicYear();
        $smAcademicYear->year = $smAcademicYearRequest->year;
        $smAcademicYear->title = $smAcademicYearRequest->title;
        $smAcademicYear->starting_date = date('Y-m-d', strtotime($smAcademicYearRequest->starting_date));
        $smAcademicYear->ending_date = date('Y-m-d', strtotime($smAcademicYearRequest->ending_date));
        if ($smAcademicYearRequest->copy_with_academic_year !== null) {
            $smAcademicYear->copy_with_academic_year = implode(',', $smAcademicYearRequest->copy_with_academic_year);
        }
        $smAcademicYear->created_at = $created_year;
        $smAcademicYear->school_id = Auth::user()->school_id;
        $result = $smAcademicYear->save();
        if ($result) {
            session()->forget('academic_years');
            $academic_years = SmAcademicYear::active()->where('school_id', Auth::user()->school_id)->get();
            session()->put('academic_years', $academic_years);
        }
        $sm_Gs = SmGeneralSettings::where('school_id', Auth::user()->school_id)->first();
        $sm_Gs->session_id = $smAcademicYear->id;
        $sm_Gs->academic_id = $smAcademicYear->id;
        $sm_Gs->session_year = $smAcademicYear->year;
        $sm_Gs->save();
        session()->forget('sessionId');
        session()->put('sessionId', $sm_Gs->session_id);
        session()->forget('generalSetting');
        $generalSetting = SmGeneralSettings::where('school_id', Auth::user()->school_id)->first();
        session()->put('generalSetting', $generalSetting);
        $data = \App\Models\SmMarksGrade::where('academic_id', $yr->id)->where('school_id', Auth::user()->school_id)->get();
        if (! empty($data)) {
            foreach ($data as $value) {
                $newClient = $value->replicate();
                $newClient->created_at = $created_year;
                $newClient->updated_at = $created_year;
                $newClient->academic_id = $smAcademicYear->id;
                $newClient->save();
            }
        }
        if ($smAcademicYearRequest->copy_with_academic_year !== null) {
            $tables = array_values(array_filter($smAcademicYearRequest->copy_with_academic_year));
            if ($tables !== [] && $yr) {
                $this->copyAcademicYearData($smAcademicYear, $yr, $tables, $created_year);
            }
        }
        DB::commit();
        Toastr::success('Operation successful', 'Success');

        return redirect()->back();
    }

    /**
     * Copy selected academic-year data and remap shift/class/section references.
     */
    private function copyAcademicYearData(SmAcademicYear $newYear, SmAcademicYear $oldYear, array $tables, $createdYear): void
    {
        $schoolId = Auth::user()->school_id;
        $shiftMap = [];
        $shiftKeyMap = [];
        $classMap = [];
        $sectionMap = [];

        // Shifts must be copied first so their new IDs are available to all
        // copied data that references shift_id.
        if (in_array(Shift::class, $tables, true)) {
            $oldShifts = Shift::where('academic_id', $oldYear->id)
                ->where('school_id', $schoolId)
                ->get();

            foreach ($oldShifts as $oldShift) {
                $newShift = $oldShift->replicate();
                $newShift->academic_id = $newYear->id;
                $newShift->created_at = $createdYear;
                $newShift->updated_at = $createdYear;
                $newShift->save();

                $newShiftId = (int) $newShift->id;
                $shiftMap[(int) $oldShift->id] = $newShiftId;
                $shiftKeyMap[$this->shiftMatchKey($oldShift)] = $newShiftId;
            }
        }

        $tables = array_values(array_unique($tables));
        foreach ($tables as $table) {
            if (! is_string($table) || ! class_exists($table) || ! is_subclass_of($table, Model::class)) {
                continue;
            }

            if ($table === Shift::class) {
                continue;
            }

            $data = $table::where('academic_id', $oldYear->id)
                ->where('school_id', $schoolId)
                ->withoutGlobalScopes()
                ->get();

            foreach ($data as $value) {
                $newValue = $value->replicate();
                $newValue->created_at = $createdYear;
                $newValue->updated_at = $createdYear;
                $newValue->academic_id = $newYear->id;

                if (Schema::hasColumn($value->getTable(), 'shift_id')
                    && array_key_exists('shift_id', $value->getAttributes())) {
                    $newValue->shift_id = $this->resolveCopiedShiftId(
                        (int) $value->getAttribute('shift_id'),
                        $shiftMap,
                        $shiftKeyMap
                    );
                }

                $newValue->save();

                if ($value instanceof SmClass) {
                    $classMap[(int) $value->id] = (int) $newValue->id;
                } elseif ($value instanceof SmSection) {
                    $sectionMap[(int) $value->id] = (int) $newValue->id;
                }
            }
        }

        // Copy the old class-section pairs with remapped class, section and
        // shift IDs instead of creating a shift-less class x section grid.
        $classSections = SmClassSection::withoutGlobalScopes()
            ->where('academic_id', $oldYear->id)
            ->where('school_id', $schoolId)
            ->get();

        $copiedClassSections = 0;
        foreach ($classSections as $classSection) {
            $newClassId = $classMap[(int) $classSection->class_id] ?? null;
            $newSectionId = $sectionMap[(int) $classSection->section_id] ?? null;

            if (! $newClassId || ! $newSectionId) {
                continue;
            }

            $newClassSection = new SmClassSection();
            $newClassSection->class_id = $newClassId;
            $newClassSection->section_id = $newSectionId;
            $newClassSection->school_id = $schoolId;
            $newClassSection->academic_id = $newYear->id;
            $newClassSection->active_status = $classSection->active_status ?? 1;
            $newClassSection->parent_id = $classSection->parent_id ?? null;

            $oldShiftId = (int) ($classSection->shift_id ?? 0);
            if ($oldShiftId > 0) {
                $newClassSection->shift_id = $this->resolveCopiedShiftId(
                    $oldShiftId,
                    $shiftMap,
                    $shiftKeyMap
                );
            }

            $newClassSection->created_at = $createdYear;
            $newClassSection->updated_at = $createdYear;
            $newClassSection->save();
            $copiedClassSections++;
        }

        // Fallback for cases where old class-section rows were unavailable.
        if ($copiedClassSections === 0) {
            $classes = SmClass::where('academic_id', $newYear->id)
                ->where('school_id', $schoolId)
                ->withoutGlobalScopes()
                ->get();
            $sections = SmSection::where('academic_id', $newYear->id)
                ->where('school_id', $schoolId)
                ->withoutGlobalScopes()
                ->get();

            foreach ($classes as $class) {
                foreach ($sections as $section) {
                    $newClassSection = new SmClassSection();
                    $newClassSection->class_id = $class->id;
                    $newClassSection->section_id = $section->id;
                    $newClassSection->school_id = $schoolId;
                    $newClassSection->academic_id = $newYear->id;
                    $newClassSection->shift_id = $class->shift_id;
                    $newClassSection->created_at = $createdYear;
                    $newClassSection->updated_at = $createdYear;
                    $newClassSection->save();
                }
            }
        }
    }

    private function resolveCopiedShiftId(int $oldShiftId, array $shiftMap, array $shiftKeyMap): ?int
    {
        if ($oldShiftId <= 0) {
            return null;
        }

        if (isset($shiftMap[$oldShiftId])) {
            return $shiftMap[$oldShiftId];
        }

        // Shift not copied: keep the original reference.
        if ($shiftMap === []) {
            return $oldShiftId;
        }

        // Legacy copied years may hold a previous year's shift_id. Match by
        // shift definition when the exact old ID was not part of this copy.
        $oldShift = Shift::withoutGlobalScopes()->find($oldShiftId);
        if ($oldShift) {
            $key = $this->shiftMatchKey($oldShift);
            if (isset($shiftKeyMap[$key])) {
                return $shiftKeyMap[$key];
            }
        }

        return null;
    }

    private function shiftMatchKey(Shift $shift): string
    {
        return mb_strtolower(trim((string) $shift->name))
            .'|'.trim((string) $shift->start_time)
            .'|'.trim((string) $shift->end_time);
    }

    public function show(Request $request, $id)
    {
        if (checkAdmin() === true) {
            $academic_year = SmAcademicYear::find($id);
        } else {
            $academic_year = SmAcademicYear::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
        }

        $academic_years = SmAcademicYear::where('school_id', Auth::user()->school_id)->get();
        if (ApiBaseMethod::checkUrl($request->fullUrl())) {
            $data = [];
            $data['academic_year'] = $academic_year->toArray();
            $data['academic_years'] = $academic_years->toArray();

            return ApiBaseMethod::sendResponse($data, null);
        }

        return view('backEnd.systemSettings.academic_year', ['academic_year' => $academic_year, 'academic_years' => $academic_years]);

    }

    public function edit($id)
    {
        Toastr::error('Operation Failed', 'Failed');

        return redirect()->back();
    }

    public function update(Request $request, $id)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'year' => 'required|numeric|digits:4',
            'title' => 'required|max:150',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $yr = SmAcademicYear::where('id', getAcademicId())->where('school_id', Auth::user()->school_id)->first();

        $created_year = $request->starting_date;

        if (checkAdmin() === true) {
            $academic_year = SmAcademicYear::find($request->id);
        } else {
            $academic_year = SmAcademicYear::where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
        }

        $academic_year->year = $request->year;
        $academic_year->title = $request->title;
        $academic_year->starting_date = date('Y-m-d', strtotime($request->starting_date));
        $academic_year->ending_date = date('Y-m-d', strtotime($request->ending_date));
        $academic_year->created_at = $created_year;
        if ($yr->year !== $request->year && $request->copy_with_academic_year !== null) {
            $academic_year->copy_with_academic_year = implode(',', $request->copy_with_academic_year);
        }

        $result = $academic_year->save();
        if ($result) {
            session()->forget('academic_years');
            $academic_years = SmAcademicYear::active()->where('school_id', Auth::user()->school_id)->get();
            session()->put('academic_years', $academic_years);
        }

        if (ApiBaseMethod::checkUrl($request->fullUrl())) {
            if ($result) {
                return ApiBaseMethod::sendResponse(null, 'Year has been updated successfully');
            }

            return ApiBaseMethod::sendError('Something went wrong, please try again');
        }

        if ($result) {
            Toastr::success('Operation successful', 'Success');

            return redirect('academic-year');
        }

        Toastr::error('Operation Failed', 'Failed');

        return redirect()->back();

    }

    public function destroy(Request $request, $id)
    {

        if (getAcademicId() !== $id) {
            if (checkAdmin() === true) {
                $delete_query = SmAcademicYear::find($id);
            } else {
                $delete_query = SmAcademicYear::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
            }
            $del_tables = explode(',', @$delete_query->copy_with_academic_year);
            if (! is_null($del_tables)) {
                foreach ($del_tables as $del_table) {
                    if ($del_table  && $del_table !== '0') {
                        $del_data = new $del_table();
                        $del_data = $del_data->where('academic_id', $id)->delete();
                    }
                }
            }
            SmClassSection::where('academic_id', $request->id)->where('school_id', Auth::user()->school_id)->delete();
            $delete_query->delete();
            if ($delete_query) {
                session()->forget('academic_years');
                $academic_years = SmAcademicYear::active()->where('school_id', Auth::user()->school_id)->get();
                session()->put('academic_years', $academic_years);
                Toastr::success('Operation successful', 'Success');

                return redirect()->back();
            }
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();

        }
        Toastr::warning('You cannot delete current academic year.', 'Warning');

        return redirect()->back();

    }
}
