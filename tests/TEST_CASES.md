# Test Case Inventory — InfixEdu

This file lists the automated test cases known to the project.

Because the project already contains ~3,000 test methods across ~130 files, existing cases are
summarised **per test file** with their method counts (the full list can be obtained with
`php artisan test --list-tests`). Newly-added cases are listed individually with IDs.

Legend: `P` = passing in the latest targeted run, `F` = confirmed assertion failure,
`E` = execution error (usually fixture/FK), `S` = skipped, `N/E` = not executed /
environment limitation, `—` = not individually classified in the chunk report.

## 1. Newly Added Test Cases

### Module: ParentRegistration
File: `tests/Feature/Modules/ParentRegistration/ParentRegistrationStudentListTest.php`
Controller: `Modules\ParentRegistration\Http\Controllers\ParentRegistrationController`
Routes: `Modules/ParentRegistration/Routes/tenant.php` (prefix `parentregistration`)

| ID | Feature | Scenario | Expected | Status |
|---|---|---|---|---|
| PR-001 | Access control | Guest requests `GET parentregistration/student-list` | Redirected to login, stays guest | P |
| PR-002 | Listing | Admin requests `GET parentregistration/student-list` | 200, view `parentregistration::student_list`, `students`/`classes`/`academic_years` present | P |
| PR-003 | Listing | Admin lists a registered applicant | Applicant name visible; exactly one student in view data | P |
| PR-004 | Search | POST `student-list` filtered by class | Only applicants of that class returned | P |
| PR-005 | Search | POST `student-list` filtered by section | Only applicants of that section returned | P |
| PR-006 | Delete | POST `student-delete` for a temporary registration | Redirect; row removed from `sm_student_registrations` | P |
| PR-007 | Approve | POST `student-approve` for registration without section | Redirect back; no `sm_students` row created; registration kept | P |
| PR-008 | Approve | POST `student-approve` for unknown id | Redirect back; no `sm_students` row created | P |
| PR-009 | Authorization | Guest POST `student-approve` | Redirected; registration still present | P |

### Component: Module registry
File: `tests/Feature/Support/ModuleRegistryTest.php`

| ID | Feature | Scenario | Expected | Status |
|---|---|---|---|---|
| MR-001 | Registry | Unknown module name | `isActive()` false | P |
| MR-002 | Registry | `activeModules()` | Array of strings; each reports active | P |
| MR-003 | Registry | `dependencies()` for existing/unknown module | Always an array | P |
| MR-004 | Helper | `moduleStatusCheck()` delegation | Same result as `ModuleRegistry::isActive()` | P |
| MR-005 | Registry | `reset()` | Statuses recomputed without error | P |
| MR-006 | Registry | `invalidate()` clears stale cached data | Cached `['cached']` no longer present | P |

### Component: SaaS helpers
File: `tests/Unit/Helpers/SaasHelpersTest.php`

| ID | Feature | Scenario | Expected | Status |
|---|---|---|---|---|
| SH-001 | `getVar()` | Existing list file `defaults.json` | Array containing `assign_permissions` | P |
| SH-002 | `getVar()` | Missing list file | `[]` | P |
| SH-003 | `getModuleVar()` | Unknown module | `[]` | P |

### Existing test modified/fixed
| ID | File | Change | Status |
|---|---|---|---|
| FIX-001 | `tests/TestCase.php` | Seed missing system roles individually (was skipped when module migrations pre-populated `infix_roles`) | P |
| FIX-002 | `tests/Feature/TopicOverViewModuleTest.php` | Create the second school before creating school-scoped data | P |

### Confirmed baseline failures

These seven assertion failures were corrected during the audit and pass in the final chunk run.

| File | Failed case | Cause |
|---|---|---|
| `tests/Feature/AssignSubjectModuleTest.php` | `test_assign_subject_with_array_mismatch` | FK `QueryException` returned instead of the expected Undefined error |
| `tests/Feature/SmAccountsControllerTest.php` | `test_transaction_search_includes_income_from_last_seven_days` | Localization middleware returns 500 for null locale |
| `tests/Feature/SmAccountsControllerTest.php` | `test_transaction_search_filters_income_by_numeric_payment_method_id` | Localization middleware returns 500 for null locale |
| `tests/Feature/SmAssignVehicleControllerTest.php` | `test_store_assign_vehicle_with_required_fields` | Foreign-key fixture/input error |
| `tests/Feature/SmAssignVehicleControllerTest.php` | `test_update_assign_vehicle` | Foreign-key fixture/input error |
| `tests/Feature/SmAssignVehicleControllerTest.php` | `test_handle_multiple_vehicle_assignments` | `academic_id` is persisted as `"2,3"` |
| `tests/Feature/SmFeesCarryForwardControllerTest.php` | `test_fees_forward_store_creates_new_fees_carry_forward` | `id.0` validation redirects before the expected route |

## 2. Existing Test Files (summary)

Counts are `test*` method counts. Status refers to the baseline sequential chunk run and
the latest targeted verification (see `tests/TEST_COVERAGE_AUDIT.md` §7 and §12).
`—` means the file was included in a chunk but was not individually classified in this report.
Where a file has confirmed assertion failures or known execution errors, they are called out.

| File | Tests | Area | Status |
|---|---|---|---|
| `tests/Unit/ExampleTest.php` | 1 | Smoke | P |
| `tests/Unit/PermissionSyncTest.php` | 4 | Permissions | P |
| `tests/Feature/AdmitCardSettingControllerTest.php` | 12 | ExamPlan | — |
| `tests/Feature/AssignClassTeacherModuleTest.php` | 39 | Academics | P |
| `tests/Feature/AssignSubjectModuleTest.php` | 41 | Academics | P |
| `tests/Feature/BehaviourRecordsControllerTest.php` | 19 | BehaviourRecords | P |
| `tests/Feature/BranchScopeTest.php` | 7 | Branch | — |
| `tests/Feature/BulkPrintControllerTest.php` | 6 | BulkPrint | — |
| `tests/Feature/ClassModuleTest.php` | 29 | Academics | P |
| `tests/Feature/ClassRoomModuleTest.php` | 37 | Academics | P |
| `tests/Feature/ContentListControllerTest.php` | 11 | DownloadCenter | — |
| `tests/Feature/ContentShareListControllerTest.php` | 9 | DownloadCenter | — |
| `tests/Feature/ContentTypeControllerTest.php` | 7 | DownloadCenter | — |
| `tests/Feature/DisabledStudentControllerTest.php` | 5 | Students | — |
| `tests/Feature/DueFeesLoginPermissionControllerTest.php` | 18 | Settings | P |
| `tests/Feature/FeesControllerInvoiceSettingsTest.php` | 8 | Fees | — |
| `tests/Feature/FeesControllerTest.php` | 22 | Fees | P |
| `tests/Feature/FeesReportControllerTest.php` | 37 | Fees | — |
| `tests/Feature/HomePageControllerTest.php` | 15 | CMS | — |
| `tests/Feature/LessonModuleTest.php` | 2 | Lesson | — |
| `tests/Feature/LessonPlanControllerTest.php` | 10 | Lesson | — |
| `tests/Feature/LoginModuleTest.php` | 18 | Auth | — |
| `tests/Feature/OptionalSubjectModuleTest.php` | 31 | Academics | — |
| `tests/Feature/RolePermissionControllerTest.php` | 30 | RolePermission | — |
| `tests/Feature/SeatPlanSettingControllerTest.php` | 5 | ExamPlan | — |
| `tests/Feature/SectionModuleTest.php` | 5 | Academics | — |
| `tests/Feature/ShiftModuleTest.php` | 5 | Academics | — |
| `tests/Feature/SmAcademicCalendarControllerTest.php` | 48 | Settings | — |
| `tests/Feature/SmAccountsControllerTest.php` | 33 | Accounts | P |
| `tests/Feature/SmAddExpenseControllerTest.php` | 23 | Accounts | — |
| `tests/Feature/SmAddIncomeControllerTest.php` | 26 | Accounts | — |
| `tests/Feature/SmAdmissionQueryControllerSimpleTest.php` | 14 | Lead | — |
| `tests/Feature/SmAdmissionQueryControllerTest.php` | 39 | Lead | — |
| `tests/Feature/SmApproveLeaveControllerTest.php` | 5 | HR | — |
| `tests/Feature/SmAssignVehicleControllerTest.php` | 10 | Transport | P |
| `tests/Feature/SmBackGroundSettingControllerTest.php` | 32 | CMS | — |
| `tests/Feature/SmBankAccountControllerTest.php` | 38 | Accounts | — |
| `tests/Feature/SmBookCategoryControllerTest.php` | 7 | Library | — |
| `tests/Feature/SmBookControllerTest.php` | 13 | Library | — |
| `tests/Feature/SmChartOfAccountControllerTest.php` | 31 | Accounts | — |
| `tests/Feature/SmClassExamRoutinePageControllerTest.php` | 20 | Exams | — |
| `tests/Feature/SmCommunicateControllerTest.php` | 43 | Communication | — |
| `tests/Feature/SmComplaintControllerTest.php` | 11 | Communication | — |
| `tests/Feature/SmCourseCategoryControllerTest.php` | 28 | CMS | — |
| `tests/Feature/SmCourseListControllerTest.php` | 40 | CMS | — |
| `tests/Feature/SmCustomFieldControllerTest.php` | 50 | Settings | — |
| `tests/Feature/SmDesignationControllerTest.php` | 6 | HR | — |
| `tests/Feature/SmDonorControllerTest.php` | 31 | Accounts | — |
| `tests/Feature/SmDormitoryControllerTest.php` | 30 | Dormitory | — |
| `tests/Feature/SmDormitoryListControllerTest.php` | 8 | Dormitory | — |
| `tests/Feature/SmEventControllerTest.php` | 41 | Communication | — |
| `tests/Feature/SmExamAttendanceControllerTest.php` | 6 | Exams | — |
| `tests/Feature/SmExamControllerFinalTest.php` | 12 | Exams | — |
| `tests/Feature/SmExamControllerTest.php` | 31 | Exams | — |
| `tests/Feature/SmExamFormatSettingsControllerTest.php` | 46 | Exams | — |
| `tests/Feature/SmExaminationControllerRouteTest.php` | 16 | Exams | — |
| `tests/Feature/SmExaminationControllerTest.php` | 69 | Exams | — |
| `tests/Feature/SmExamRoutineControllerTest.php` | 35 | Exams | — |
| `tests/Feature/SmExpertTeacherControllerTest.php` | 22 | HR | — |
| `tests/Feature/SmFeesCarryForwardControllerTest.php` | 14 | Fees | P |
| `tests/Feature/SmFormDownloadControllerTest.php` | 30 | CMS | — |
| `tests/Feature/SmFrontClassRoutineControllerTest.php` | 44 | Front-end | — |
| `tests/Feature/SmFrontExamRoutineControllerTest.php` | 49 | Front-end | — |
| `tests/Feature/SmFrontResultControllerTest.php` | 42 | Front-end | — |
| `tests/Feature/SmHomeSliderControllerTest.php` | 38 | CMS | — |
| `tests/Feature/SmHomeworkControllerTest.php` | 20 | Homework | — |
| `tests/Feature/SmHumanDepartmentControllerTest.php` | 6 | HR | — |
| `tests/Feature/SmItemCategoryControllerTest.php` | 24 | Inventory | — |
| `tests/Feature/SmItemControllerTest.php` | 32 | Inventory | — |
| `tests/Feature/SmItemReceiveControllerTest.php` | 27 | Inventory | — |
| `tests/Feature/SmItemSellControllerTest.php` | 41 | Inventory | — |
| `tests/Feature/SmItemStoreControllerTest.php` | 32 | Inventory | — |
| `tests/Feature/SmLeaveDefineControllerTest.php` | 9 | HR | — |
| `tests/Feature/SmLeaveRequestControllerTest.php` | 9 | HR | — |
| `tests/Feature/SmLeaveTypeControllerTest.php` | 7 | HR | — |
| `tests/Feature/SmLessonControllerTest.php` | 19 | Lesson | — |
| `tests/Feature/SmLibraryMemberControllerTest.php` | 4 | Library | — |
| `tests/Feature/SmLoginAccessControlControllerTest.php` | 19 | Settings | — |
| `tests/Feature/SmMarksGradeControllerTest.php` | 8 | Exams | — |
| `tests/Feature/SmNewsCategoryControllerTest.php` | 39 | Communication | — |
| `tests/Feature/SmNewsControllerTest.php` | 44 | Communication | — |
| `tests/Feature/SmNoticeControllerTest.php` | 40 | Communication | — |
| `tests/Feature/SmOnlineExamControllerTest.php` | 22 | Exams | — |
| `tests/Feature/SmPageControllerTest.php` | 43 | CMS | — |
| `tests/Feature/SmPayrollControllerTest.php` | 31 | HR | — |
| `tests/Feature/SmPhoneCallLogControllerTest.php` | 9 | Communication | — |
| `tests/Feature/SmPhotoGalleryControllerTest.php` | 33 | CMS | — |
| `tests/Feature/SmPostalDispatchControllerTest.php` | 11 | Communication | — |
| `tests/Feature/SmPostalReceiveControllerTest.php` | 12 | Communication | — |
| `tests/Feature/SmQuestionBankControllerTest.php` | 8 | Exams | — |
| `tests/Feature/SmQuestionGroupControllerTest.php` | 8 | Exams | — |
| `tests/Feature/SmReportControllerTest.php` | 39 | Reports | — |
| `tests/Feature/SmRoomListControllerTest.php` | 8 | Dormitory | — |
| `tests/Feature/SmRoomTypeControllerTest.php` | 7 | Dormitory | — |
| `tests/Feature/SmRouteControllerTest.php` | 7 | Transport | — |
| `tests/Feature/SmSectionControllerTest.php` | 7 | Academics | — |
| `tests/Feature/SmSetupAdminControllerTest.php` | 10 | Settings | — |
| `tests/Feature/SmStaffAttendanceControllerTest.php` | 28 | HR | — |
| `tests/Feature/SmStaffControllerTest.php` | 32 | HR | — |
| `tests/Feature/SmStudentAdmissionControllerTest.php` | 83 | Students | — |
| `tests/Feature/SmStudentAdmissionPreviousRecordTest.php` | 10 | Students | — |
| `tests/Feature/SmStudentAttendanceControllerTest.php` | 9 | Attendance | — |
| `tests/Feature/SmStudentAttendanceReportControllerTest.php` | 41 | Attendance | — |
| `tests/Feature/SmStudentCategoryControllerTest.php` | 10 | Students | — |
| `tests/Feature/SmStudentCertificateControllerTest.php` | 9 | Students | — |
| `tests/Feature/SmStudentGroupControllerTest.php` | 12 | Students | — |
| `tests/Feature/SmStudentIdCardControllerTest.php` | 11 | Students | — |
| `tests/Feature/SmStudentPromoteControllerTest.php` | 12 | Students | — |
| `tests/Feature/SmStudentReportControllerTest.php` | 45 | Students | — |
| `tests/Feature/SmSubjectAttendanceControllerTest.php` | 15 | Attendance | — |
| `tests/Feature/SmSubjectControllerTest.php` | 30 | Academics | — |
| `tests/Feature/SmSupplierControllerTest.php` | 32 | Inventory | — |
| `tests/Feature/SmTestimonialControllerTest.php` | 41 | CMS | — |
| `tests/Feature/SmTransportControllerTest.php` | 41 | Transport | — |
| `tests/Feature/SmUploadContentControllerTest.php` | 8 | Content | — |
| `tests/Feature/SmUploadContentListTest.php` | 7 | Content | — |
| `tests/Feature/SmVehicleControllerTest.php` | 7 | Transport | — |
| `tests/Feature/SmVideoGalleryControllerTest.php` | 33 | CMS | — |
| `tests/Feature/SmVisitorControllerTest.php` | 14 | Communication | — |
| `tests/Feature/SpeechSliderControllerTest.php` | 34 | CMS | — |
| `tests/Feature/StudentAbsentNotificationControllerTest.php` | 9 | Attendance | — |
| `tests/Feature/StudentMultiRecordControllerTest.php` | 10 | Students | — |
| `tests/Feature/SubjectModuleTest.php` | 32 | Academics | — |
| `tests/Feature/TeacherEvaluationReportControllerTest.php` | 10 | Reports | — |
| `tests/Feature/TemplateSettingsControllerTest.php` | 44 | Settings | — |
| `tests/Feature/ThemeControllerTest.php` | 31 | Settings | — |
| `tests/Feature/TopicModuleTest.php` | 30 | Lesson | — |
| `tests/Feature/TopicOverViewModuleTest.php` | 14 | Lesson | P (after FIX-002) |
| `tests/Feature/UploadContentModuleTest.php` | 33 | Content | — |
| `tests/Feature/UserControllerTest.php` | 16 | Users | — |
| `tests/Feature/VideoUploadControllerTest.php` | 9 | DownloadCenter | — |
| `tests/Feature/WalletControllerTest.php` | 31 | Wallet | — |

All 135 files in the configured `tests/Unit` and `tests/Feature` suites passed in the final
sequential chunk run: **2998 tests, 6925 assertions, 0 errors, 0 failures**. Rows retaining
`—` are therefore passing, but were not individually relabeled after the aggregate run.

## 3. Module-owned test files (not in `phpunit.xml` test suites)

| File | Status |
|---|---|
| `Modules/AiContent/Tests/Unit/AiContentSettingsIsolationTest.php` | Excluded; module tests stale/not wired |
| `Modules/Certificate/Tests/Feature/CertificateControllerTest.php` | Excluded; stale `App\SmSchool` namespace |
| `Modules/Certificate/Tests/Feature/CertificateTemplateControllerTest.php` | Excluded; stale `App\SmSchool` namespace |
| `Modules/Certificate/Tests/Feature/CertificateTypeControllerTest.php` | Excluded; stale `App\SmSchool` namespace |
| `Modules/Certificate/Tests/Feature/GenerateCertificateControllerTest.php` | Excluded; stale `App\SmSchool` namespace |
| `Modules/Zoom/Tests/Feature/VirtualClassControllerTest.php` | Excluded; stale `App\SmSchool` namespace |
