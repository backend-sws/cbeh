<?php

namespace App\Http\Controllers\Admin;

use App\Models\User;
use App\Models\Patient;
use App\Models\IpdPatient;
use App\Models\OpdPatient;
use App\Models\Prescription;
use App\Models\Appointment;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\DoctorProfile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Validator;
use App\Services\PatientMergeService;


class UserController extends Controller
{

    public function user_list(Request $request, $name)
    {
        $currentUser = auth()->user();

        // If current user is not Admin, then only allow 'Patient' role
        if (!$currentUser->hasRole('Admin') && $name !== 'Patient') {
            abort(403, 'Unauthorized access.');
        }

        $perPage = (int) $request->input('perPage', 10);
        $search = trim($request->input('search', ''));
        $gender = $request->input('gender', '');
        $from_date = $request->input('from_date', '');
        $to_date = $request->input('to_date', '');

        $role = Role::where('name', $name)->first();

        if (!$role) {
            $users = collect();
            return view('user-list', compact('users', 'name', 'search', 'gender', 'from_date', 'to_date', 'perPage'));
        }

        $query = $role->users();

        if ($name === 'Patient') {
            $query->leftJoin('patients', 'users.id', '=', 'patients.user_id')
                ->select(
                    'users.id',
                    'users.name',
                    'users.email',
                    'users.phone',
                    'users.gender',
                    'users.age',
                    'users.address',
                    'users.created_at',
                    'patients.patient_unique_id as uhid'
                );
        } else {
            $query->select('users.*');
        }

        if (!empty($search)) {
            $query->where(function ($q) use ($search, $name) {
                $q->where('users.name', 'like', '%' . $search . '%')
                  ->orWhere('users.phone', 'like', '%' . $search . '%')
                  ->orWhere('users.email', 'like', '%' . $search . '%');
                if ($name === 'Patient') {
                    $q->orWhere('patients.patient_unique_id', 'like', '%' . $search . '%')
                      ->orWhere('users.address', 'like', '%' . $search . '%');
                }
            });
        }

        if (!empty($gender)) {
            $query->where('users.gender', $gender);
        }

        if (!empty($from_date)) {
            $query->whereDate('users.created_at', '>=', $from_date);
        }

        if (!empty($to_date)) {
            $query->whereDate('users.created_at', '<=', $to_date);
        }

        $users = $query->orderBy('users.id', 'desc')->paginate($perPage)->withQueryString();

        return view('user-list', compact('users', 'name', 'search', 'gender', 'from_date', 'to_date', 'perPage'));
    }
    public function add_user($name)
    {
        return view('admin.add-user', compact('name'));
    }

    public function add_user_save(Request $request, $name)
    {
        try {
            // ✅ Validation
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email|unique:users,email',

                'name' => 'required|string|max:255',
                // 'last_name' => 'required|string|max:255',
                'password' => 'nullable|min:8|confirmed', // now optional
                'gender' => 'required|string',
                'phone' => 'nullable|digits:10',
                'alternate_phone' => 'nullable|digits:10',
                'dob' => 'nullable|date',
                'age' => 'nullable|integer|min:0|max:150',
                'age_month' => 'nullable|integer|min:0|max:11',
                'guardian_name' => 'nullable|string|max:255',
                'blood_group' => 'nullable|string|max:10',
                'marital_status' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:1000',
                'alternate_address' => 'nullable|string|max:1000',
                'remarks' => 'nullable|string|max:1000',
                'allergies' => 'nullable|string|max:1000',
                'facebook_url' => 'nullable|url',
                'instagram_url' => 'nullable|url',
                'twitter_url' => 'nullable|url',
                'linkedin_url' => 'nullable|url',
                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'adhar_number' => 'nullable|string|max:12|min:12',
            ]);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput();
            }

            // ✅ Check valid role
            $role = Role::where(['name' => $name])->exists();
            if (!$role) {
                return redirect()->back()->with('error', 'Role is undefined, please change role !');
            }

            // ✅ Duplicate Patient Check (Same Phone + Same/Similar Name)
            if ($name === 'Patient' && !empty($request->phone) && $request->phone !== '0000000000') {
                $cleanedInputName = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $request->name)));
                $existingPatient = User::role('Patient')
                    ->where('phone', $request->phone)
                    ->get()
                    ->first(function ($u) use ($cleanedInputName) {
                        $existingCleaned = strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $u->name)));
                        if ($existingCleaned === $cleanedInputName) {
                            return true;
                        }
                        if (!empty($cleanedInputName) && soundex($existingCleaned) === soundex($cleanedInputName)) {
                            return true;
                        }
                        return false;
                    });

                if ($existingPatient) {
                    $existingUhid = Patient::where('user_id', $existingPatient->id)->value('patient_unique_id');
                    return redirect()->back()
                        ->with('error', "Duplicate Patient detected! Patient '{$existingPatient->name}' with Phone '{$existingPatient->phone}' is already registered with UHID: '{$existingUhid}'. Please select this patient instead of creating a duplicate.")
                        ->withInput();
                }
            }

            DB::beginTransaction();

            // ✅ Handle image upload
            $imageName = null;
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('avatar'), $imageName);
            }

            // ✅ Decide password
            $password = $request->password;
            if (empty($password)) {
                if (!empty($request->dob)) {
                    // Format DOB as ddmmyyyy
                    $password = date('dmY', strtotime($request->dob));
                } else {
                    // fallback if no DOB entered
                    $password = Str::random(10);
                }
            }

            if ($request->email) {
                $emailExists = User::where('email', $request->email)->exists();
                // dd($emailExists);
                if ($emailExists) {
                    // dd($emailExists);
                    return redirect()->back()->with('error', 'Email already exists, please use a different email !');
                }
            }

            // ✅ Create user
            $user = User::create([
                'email' => $request->email,
                'name' => $request->name,
                // 'first_name' => $request->first_name,
                // 'last_name' => $request->last_name,
                'role' => $name,
                'phone' => $request->phone,
                'alternate_phone' => $request->alternate_phone,
                'dob' => $request->dob,
                'age' => $request->age,
                'age_month' => $request->age_month,
                'guardian_name' => $request->guardian_name,
                'gender' => $request->gender,
                'blood_group' => $request->blood_group,
                'marital_status' => $request->marital_status,
                'address' => $request->address,
                'alternate_address' => $request->alternate_address,
                'remarks' => $request->remarks,
                'allergies' => $request->allergies,
                'password' => bcrypt($password), // ✅ secure password
                'facebook_url' => $request->facebook_url,
                'instagram_url' => $request->instagram_url,
                'twitter_url' => $request->twitter_url,
                'linkedin_url' => $request->linkedin_url,
                'image' => $imageName,
                'adhar_number' => $request->adhar_number
            ]);



            //  Assign role
            $user->assignRole($name);

            //  Special logic based on role
            if ($user->hasRole('Doctor')) {
                DoctorProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'specialization' => 'Cardiologist',
                        'degree' => 'MBBS, MD',
                        'experience_years' => 42,
                        'hospital_name' => 'Apollo Hospital, West Ham',
                        'consulting_fee' => '500',
                        'rating' => '5',
                    ]
                );
            } elseif ($user->hasRole('Patient')) {
                $uhid = strtoupper(Patient::generateUniquePatientId());
                Patient::create([
                    'user_id' => $user->id,
                    'patient_unique_id' => $uhid
                ]);
                $user->update(['uhid' => $uhid]);
            }

            DB::commit();

            // ✅ Redirect back
            $redirect_to = route('admin.users.user_list', $name);
            return redirect()->to($redirect_to)->with('success', 'New User Added Successfully !');

        } catch (\Throwable $e) {
            DB::rollBack();
            return redirect()->back()->with('error', 'Some error Occurred ! ' . $e->getMessage());
        }
    }




    public function edit_user(Request $request, $name, $id)
    {
        $user = User::find($id);
        if (!$user) {
            session()->flash('message', 'User Not Found!');
            return redirect()->back();
        }
        return view('admin.edit-user', compact('name', 'id', 'user'));
    }

    public function edit_user_save(Request $request, $name, $id)
    {
        try {
            // Fetch user from the database
            $user = User::find($id);
            if (!$user) {
                session()->flash('message', 'User Not Found!');
                return redirect()->back();
            }

            // Define validation rules for updating user
            $validator = Validator::make($request->all(), [
                'name' => 'required|string|max:255',
                // 'last_name' => 'required|string|max:255',
                'email' => 'nullable|email|unique:users,email,' . $id,
                'password' => 'nullable|min:8|confirmed',
                'gender' => 'required|string',
                'phone' => 'nullable|digits:10',
                'alternate_phone' => 'nullable|digits:10',
                'dob' => 'nullable|date',
                'age' => 'nullable|integer|min:0|max:150',
                'age_month' => 'nullable|integer|min:0|max:11',
                'guardian_name' => 'nullable|string|max:255',
                'blood_group' => 'nullable|string|max:10',
                'marital_status' => 'nullable|string|max:20',
                'address' => 'nullable|string|max:1000',
                'alternate_address' => 'nullable|string|max:1000',
                'remarks' => 'nullable|string|max:1000',
                'allergies' => 'nullable|string|max:1000',
                'facebook_url' => 'nullable|url',
                'instagram_url' => 'nullable|url',
                'twitter_url' => 'nullable|url',
                'linkedin_url' => 'nullable|url',
                'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
                'adhar_number' => 'nullable|digits:12'
            ]);

            // Check if validation fails
            if ($validator->fails()) {
                return response()->json(['msg' => 'Validation errors occurred!', 'errors' => $validator->errors(), 'status' => 422]);
            }

            // check role is valid
            $role = Role::where(['name' => $name])->exists();
            if (!$role) {
                return response()->json(['errors' => 'Role is undefined,please change role !', 'status' => 500]);
            }

            DB::beginTransaction();

            // Handle image upload if a new file is provided
            $imageName = $user->image; // Keep the existing image by default
            if ($request->hasFile('image')) {
                // Delete the old image if it exists
                if ($user->image && file_exists(public_path('avatar/' . $user->image))) {
                    unlink(public_path('avatar/' . $user->image));
                }
                // Upload the new image
                $file = $request->file('image');
                $imageName = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $file->move(public_path('avatar'), $imageName);
            }

            // dd($request->all());
            // Update user details in the database
            $user->update([
                'email' => $request->email,
                'name' => $request->name,
                // 'first_name' => $request->first_name,
                // 'last_name' => $request->last_name,
                'role' => $name,
                'phone' => $request->phone,
                'alternate_phone' => $request->alternate_phone,
                'dob' => $request->dob,
                'age' => $request->age,
                'age_month' => $request->age_month,
                'guardian_name' => $request->guardian_name,
                'gender' => $request->gender,
                'blood_group' => $request->blood_group,
                'marital_status' => $request->marital_status,
                'address' => $request->address,
                'alternate_address' => $request->alternate_address,
                'remarks' => $request->remarks,
                'allergies' => $request->allergies,
                'password' => $request->password ? bcrypt($request->password) : $user->password,
                'facebook_url' => $request->facebook_url,
                'instagram_url' => $request->instagram_url,
                'twitter_url' => $request->twitter_url,
                'linkedin_url' => $request->linkedin_url,
                'image' => $imageName,
                'adhar_number' => $request->adhar_number
            ]);

            $user->assignRole($name);

            // create Doctor profile
            if ($user->hasRole('Doctor')) {
                DoctorProfile::updateOrCreate(
                    ['user_id' => $user->id],
                    [
                        'specialization' => 'Cardiologist',
                        'degree' => 'MBBS, MD',
                        'experience_years' => 42,
                        'hospital_name' => 'Apollo Hospital, West Ham',
                        'consulting_fee' => '500',
                        'rating' => '5',
                    ]
                );
            }

            DB::commit();
            $redirect_to = route('admin.users.user_list', $name);
            return response()->json(['msg' => 'User updated successfully!', 'redirect_to' => $redirect_to, 'status' => 200]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['msg' => 'An error occurred while updating the user.', 'errors' => $e->getMessage(), 'status' => 500]);
        }


    }

    public function delete_user($id)
    {
        try {
            $user = User::findOrFail($id);

            // Check if user has a doctor role
            if ($user->hasRole('Doctor')) {
                // Check for linked IPD patients
                $ipdPatientCount = IpdPatient::where('doctor_id', $user->id)->count();
                
                // Check for linked prescriptions (OPD/IPD)
                $prescriptionCount = Prescription::where('doctor_id', $user->id)->count();
                
                // Check for linked appointments
                $appointmentCount = Appointment::where('doctor_id', $user->id)->count();
                
                // If any linked records exist, prevent deletion
                if ($ipdPatientCount > 0 || $prescriptionCount > 0 || $appointmentCount > 0) {
                    return redirect()->back()->with('error', 
                        "Cannot delete! This doctor has {$ipdPatientCount} IPD patients, {$prescriptionCount} prescriptions, and {$appointmentCount} appointments."
                    );
                }
            }

            // Check if user has patient role and has linked records
            if ($user->hasRole('Patient')) {
                // Check for linked IPD admissions
                $ipdCount = IpdPatient::where('patient_id', $user->id)->count();
                
                // Check for linked appointments
                $appointmentCount = Appointment::where('patient_id', $user->id)->count();
                
                if ($ipdCount > 0 || $appointmentCount > 0) {
                    return redirect()->back()->with('error', 
                        "Cannot delete! This patient has {$ipdCount} IPD admissions and {$appointmentCount} appointments."
                    );
                }
            }

            $user->delete();
            return redirect()->back()->with('success', 'User deleted successfully!');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Delete failed! ' . $e->getMessage());
        }
    }

    /**
     * Realtime check if phone number already exists for a Patient
     */
    public function check_phone(Request $request)
    {
        $phone = trim($request->input('phone'));
        if (empty($phone) || strlen($phone) < 10 || $phone === '0000000000') {
            return response()->json(['exists' => false, 'patients' => []]);
        }

        $patients = User::role('Patient')
            ->leftJoin('patients', 'users.id', '=', 'patients.user_id')
            ->where('users.phone', $phone)
            ->select(
                'users.id',
                'users.name',
                'users.phone',
                'users.gender',
                'users.age',
                'users.address',
                'patients.patient_unique_id as uhid'
            )
            ->get();

        return response()->json([
            'exists' => $patients->isNotEmpty(),
            'patients' => $patients
        ]);
    }

    /**
     * Realtime check for potential matching patients using Name, Phone, Age, Address & Gender
     */
    public function check_potential_matches(Request $request)
    {
        $name = trim($request->input('name', ''));
        $phone = trim($request->input('phone', ''));
        $address = trim($request->input('address', ''));
        $age = $request->input('age');
        $gender = trim($request->input('gender', ''));

        if (empty($name) && (empty($phone) || strlen($phone) < 4)) {
            return response()->json([
                'has_matches' => false,
                'high_risk' => false,
                'matches' => [],
            ]);
        }

        $cleanStr = function($str) {
            return strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $str ?? '')));
        };

        $cName = $cleanStr($name);
        $cPhone = preg_replace('/[^0-9]/', '', $phone);

        $query = User::role('Patient')
            ->leftJoin('patients', 'users.id', '=', 'patients.user_id')
            ->select(
                'users.id',
                'users.name',
                'users.phone',
                'users.gender',
                'users.age',
                'users.address',
                'users.created_at',
                'patients.patient_unique_id as uhid'
            );

        $query->where(function($q) use ($phone, $cPhone, $name, $cName) {
            if (!empty($cPhone) && strlen($cPhone) >= 6 && $cPhone !== '0000000000') {
                $q->orWhere('users.phone', 'LIKE', '%' . substr($cPhone, -10) . '%');
            }
            if (!empty($name) && strlen($name) >= 3) {
                $q->orWhere('users.name', 'LIKE', '%' . $name . '%');
                $q->orWhereRaw('SOUNDEX(users.name) = SOUNDEX(?)', [$name]);
            }
        });

        $candidates = $query->limit(50)->get();
        $matches = [];
        $inputWords = array_filter(preg_split('/[\s,]+/', strtolower($address)), fn($w) => strlen($w) >= 3);

        foreach ($candidates as $cand) {
            $candCName = $cleanStr($cand->name);
            $candPhone = preg_replace('/[^0-9]/', '', $cand->phone ?? '');
            $score = 0;
            $reasons = [];
            $isHigh = false;

            $phoneMatches = (!empty($cPhone) && strlen($cPhone) >= 6 && $candPhone === $cPhone);
            $nameExact = (!empty($cName) && $candCName === $cName);
            $nameSimilar = (!empty($cName) && !empty($candCName) && soundex($cName) === soundex($candCName));

            // 1. Phone match
            if ($phoneMatches) {
                if ($nameExact || $nameSimilar) {
                    $score += 90;
                    $isHigh = true;
                    $reasons[] = 'Exact Phone & Same Name';
                } else {
                    $score += 50;
                    $reasons[] = 'Same Mobile Number (Possible Family Member)';
                }
            }

            // 2. Address word overlap
            $common = [];
            if (!empty($inputWords) && !empty($cand->address)) {
                $candWords = array_filter(preg_split('/[\s,]+/', strtolower($cand->address)), fn($w) => strlen($w) >= 3);
                $common = array_intersect($inputWords, $candWords);
                if (!empty($common)) {
                    $score += 25;
                    $reasons[] = 'Matching Address (' . implode(', ', array_slice($common, 0, 2)) . ')';
                }
            }

            // 3. Age matching
            $ageDiff = null;
            if (!empty($age) && !empty($cand->age)) {
                $ageDiff = abs((int)$age - (int)$cand->age);
                if ($ageDiff == 0) {
                    $score += 20;
                    $reasons[] = 'Exact Same Age (' . $cand->age . ' yrs)';
                } elseif ($ageDiff <= 3) {
                    $score += 10;
                    $reasons[] = 'Similar Age (' . $cand->age . ' yrs)';
                }
            }

            // 4. Name matching
            if ($nameExact) {
                $score += 40;
                if (!$phoneMatches) {
                    $reasons[] = 'Exact Name Match';
                }
            } elseif ($nameSimilar) {
                $score += 25;
                if (!$phoneMatches) {
                    $reasons[] = 'Phonetically Similar Name';
                }
            }

            // 5. Gender matching
            if (!empty($gender) && !empty($cand->gender) && strcasecmp($gender, $cand->gender) === 0) {
                $score += 10;
            }

            // Mark high probability duplicate if same name + matching age or address (even with different phone)
            if (($nameExact || $nameSimilar) && ($score >= 70 || ($ageDiff !== null && $ageDiff <= 3 && !empty($common)))) {
                $isHigh = true;
            }

            if ($score >= 35) {
                $ipdCount = DB::table('ipd_patients')->where('patient_id', $cand->id)->count();
                $opdCount = DB::table('opd_patients')->where('patient_id', $cand->id)->count();

                $matches[] = [
                    'id' => $cand->id,
                    'name' => $cand->name,
                    'uhid' => $cand->uhid ?? 'No UHID',
                    'phone' => $cand->phone ?: 'No Phone',
                    'gender' => $cand->gender ?: 'N/A',
                    'age' => $cand->age,
                    'address' => $cand->address,
                    'created_at' => $cand->created_at ? date('d-M-Y', strtotime($cand->created_at)) : 'N/A',
                    'ipd_count' => $ipdCount,
                    'opd_count' => $opdCount,
                    'score' => $score,
                    'is_high' => $isHigh,
                    'reason' => implode(', ', $reasons),
                ];
            }
        }

        usort($matches, fn($a, $b) => $b['score'] <=> $a['score']);
        $topMatches = array_slice($matches, 0, 5);

        return response()->json([
            'has_matches' => !empty($topMatches),
            'high_risk' => collect($topMatches)->contains('is_high', true),
            'matches' => $topMatches,
        ]);
    }

    /**
     * Patient Merge View
     */
    public function merge_patients_view()
    {
        $patients = User::role('Patient')
            ->leftJoin('patients', 'users.id', '=', 'patients.user_id')
            ->select('users.id', 'users.name', 'users.phone', 'patients.patient_unique_id as uhid')
            ->orderBy('users.id', 'desc')
            ->get();

        $mergeService = app(PatientMergeService::class);
        $detectedDuplicates = $mergeService->getPotentialDuplicates();

        return view('admin.patients.merge', compact('patients', 'detectedDuplicates'));
    }

    /**
     * Preview Patient Merge counts
     */
    public function merge_patients_preview(Request $request)
    {
        $primaryId = (int)$request->input('primary_id');
        $duplicateId = (int)$request->input('duplicate_id');

        if (!$primaryId || !$duplicateId) {
            return response()->json(['success' => false, 'message' => 'Please select both patients.']);
        }

        try {
            $mergeService = app(PatientMergeService::class);
            $preview = $mergeService->previewMerge($primaryId, $duplicateId);

            return response()->json([
                'success' => true,
                'primary_name' => $preview['primary_user']->name,
                'primary_uhid' => $preview['primary_patient'] ? $preview['primary_patient']->patient_unique_id : 'N/A',
                'primary_phone' => $preview['primary_user']->phone,
                'duplicate_name' => $preview['duplicate_user']->name,
                'duplicate_uhid' => $preview['duplicate_patient'] ? $preview['duplicate_patient']->patient_unique_id : 'N/A',
                'duplicate_phone' => $preview['duplicate_user']->phone,
                'counts' => $preview['counts'],
                'total_records' => $preview['total_records'],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Execute Patient Merge
     */
    public function merge_patients_action(Request $request)
    {
        $request->validate([
            'primary_id' => 'required|integer|different:duplicate_id|exists:users,id',
            'duplicate_id' => 'required|integer|exists:users,id',
        ]);

        try {
            $mergeService = app(PatientMergeService::class);
            $result = $mergeService->merge((int)$request->primary_id, (int)$request->duplicate_id);

            return redirect()->route('admin.users.user_list', ['name' => 'Patient'])
                ->with('success', "Patient merge successful! All records migrated to {$result['primary_name']} ({$result['primary_uhid']}).");
        } catch (\Throwable $e) {
            return redirect()->back()
                ->with('error', 'Patient merge failed: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Complete 360-degree Patient Medical History & Profile
     */
    public function patient_history($id)
    {
        $patient = User::role('Patient')->findOrFail($id);
        $patientProfile = Patient::where('user_id', $id)->first();

        // 1. IPD Admissions
        $ipdAdmissions = IpdPatient::where('patient_id', $id)
            ->with(['doctor', 'beds.bedType', 'discharge', 'charges', 'payments'])
            ->orderByDesc('admission_date')
            ->get();

        // 2. OPD Visits
        $opdVisits = OpdPatient::where('patient_id', $id)
            ->with(['doctor', 'charges', 'payments'])
            ->orderByDesc('appointment_date')
            ->get();

        // 3. Prescriptions with medicines
        $prescriptions = Prescription::where('patient_id', $id)
            ->with(['doctor', 'medicines.medicine'])
            ->orderByDesc('created_at')
            ->get();

        // 4. Pathology Bills & Tests
        $pathologyBills = [];
        if (Schema::hasTable('pathology_bills')) {
            $bills = DB::table('pathology_bills')
                ->where('patient_id', $id)
                ->orderByDesc('created_at')
                ->get();

            foreach ($bills as $b) {
                $tests = [];
                if (Schema::hasTable('collection_of_pathology_tests')) {
                    $tests = DB::table('collection_of_pathology_tests')
                        ->leftJoin('pathology_tests', 'collection_of_pathology_tests.test_id', '=', 'pathology_tests.id')
                        ->where('collection_of_pathology_tests.bill_id', $b->id)
                        ->select('collection_of_pathology_tests.*', 'pathology_tests.test_name', 'pathology_tests.short_name')
                        ->get();
                }
                $pathologyBills[] = [
                    'bill' => $b,
                    'tests' => $tests
                ];
            }
        }

        // 5. Medicine Bills & Dispensed Medicines
        $medicineBills = [];
        if (Schema::hasTable('medicine_bills')) {
            $bills = DB::table('medicine_bills')
                ->where('patient_id', $id)
                ->orderByDesc('created_at')
                ->get();

            foreach ($bills as $b) {
                $items = [];
                if (Schema::hasTable('sale_medicines')) {
                    $items = DB::table('sale_medicines')
                        ->leftJoin('medicines', 'sale_medicines.medicine_id', '=', 'medicines.id')
                        ->where('sale_medicines.medicine_bill_id', $b->id)
                        ->select('sale_medicines.*', 'medicines.name as medicine_name')
                        ->get();
                }
                $medicineBills[] = [
                    'bill' => $b,
                    'items' => $items
                ];
            }
        }

        // 6. Clinical Vitals (IPD + OPD)
        $ipdVitals = Schema::hasTable('ipd_vitals') ? DB::table('ipd_vitals')->where('patient_id', $id)->orderByDesc('recorded_at')->get() : collect();
        $opdVitals = Schema::hasTable('patient_vitals') ? DB::table('patient_vitals')->where('patient_id', $id)->orderByDesc('recorded_at')->get() : collect();

        // 7. Clinical Progress Notes
        $progressNotes = Schema::hasTable('ipd_progress_notes') ? DB::table('ipd_progress_notes')->where('patient_id', $id)->orderByDesc('date_time')->get() : collect();

        // 8. Surgeries / Operations
        $operations = Schema::hasTable('operations') ? DB::table('operations')->where('patient_id', $id)->orderByDesc('operation_date')->get() : collect();

        // 9. Financial Collections & Payments
        $paymentCollections = Schema::hasTable('payment_collections') ? DB::table('payment_collections')->where('patient_id', $id)->orderByDesc('created_at')->get() : collect();

        // 10. Financial Totals Calculation
        $totalBilled = 0;
        $totalPaid = 0;

        foreach ($ipdAdmissions as $ipd) {
            $totalBilled += $ipd->charges->sum('total') ?: 0;
            $totalPaid += $ipd->payments->sum('amount') ?: 0;
        }

        foreach ($opdVisits as $opd) {
            $totalBilled += (float)($opd->standard_charge ?: 0);
            $totalBilled += $opd->charges->sum('total') ?: 0;
            $totalPaid += $opd->payments->sum('amount') ?: 0;
        }

        foreach ($pathologyBills as $pb) {
            $totalBilled += (float)($pb['bill']->amount ?? 0);
            $totalPaid += (float)($pb['bill']->paid_amount ?? 0);
        }

        foreach ($medicineBills as $mb) {
            $totalBilled += (float)($mb['bill']->net_amount ?? 0);
            $totalPaid += (float)(($mb['bill']->paid_cash ?? 0) + ($mb['bill']->paid_online ?? 0));
        }

        $totalDue = max(0, $totalBilled - $totalPaid);

        // 11. Build Master Chronological Timeline
        $timeline = [];

        // Registration
        if ($patient->created_at) {
            $timeline[] = [
                'type' => 'REGISTRATION',
                'badge' => 'Registration',
                'badge_color' => 'bg-gray-100 text-gray-800 border-gray-200',
                'icon' => 'fas fa-user-plus text-gray-600',
                'title' => 'Patient Registered in Hospital System',
                'description' => "Initial patient profile registered with UHID {$patient->uhid}.",
                'doctor' => null,
                'ref_no' => $patient->uhid,
                'timestamp' => strtotime($patient->created_at),
                'date_str' => date('d M Y, h:i A', strtotime($patient->created_at)),
                'link' => null,
            ];
        }

        // IPD Admissions & Discharges
        foreach ($ipdAdmissions as $ipd) {
            $admissionTime = !empty($ipd->admission_date) ? strtotime($ipd->admission_date) : strtotime($ipd->created_at);
            $bedName = $ipd->beds ? ($ipd->beds->name . ' (' . ($ipd->beds->bedType->title ?? 'Bed') . ')') : 'Bed Not Assigned';
            $doctorName = $ipd->doctor ? $ipd->doctor->name : 'N/A';

            $timeline[] = [
                'type' => 'IPD_ADMISSION',
                'badge' => 'IPD Admission',
                'badge_color' => 'bg-blue-100 text-blue-800 border-blue-200',
                'icon' => 'fas fa-procedures text-blue-600',
                'title' => "Admitted to In-Patient Department ({$ipd->ipd_no})",
                'description' => "Admitted by {$doctorName} into {$bedName}." . ($ipd->symptoms ? " Symptoms: {$ipd->symptoms}" : ""),
                'doctor' => $doctorName,
                'ref_no' => $ipd->ipd_no,
                'timestamp' => $admissionTime,
                'date_str' => date('d M Y, h:i A', $admissionTime),
                'link' => route('admin.ipd.detail', $ipd->id),
            ];

            if (!empty($ipd->discharge_date)) {
                $dischargeTime = strtotime($ipd->discharge_date);
                $timeline[] = [
                    'type' => 'IPD_DISCHARGE',
                    'badge' => 'Discharge',
                    'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    'icon' => 'fas fa-door-open text-emerald-600',
                    'title' => "Discharged from IPD ({$ipd->ipd_no})",
                    'description' => "Patient successfully discharged from hospital.",
                    'doctor' => $doctorName,
                    'ref_no' => $ipd->ipd_no,
                    'timestamp' => $dischargeTime,
                    'date_str' => date('d M Y, h:i A', $dischargeTime),
                    'link' => route('admin.ipd.detail', $ipd->id),
                ];
            }
        }

        // OPD Visits
        foreach ($opdVisits as $opd) {
            $opdTime = !empty($opd->appointment_date) ? strtotime($opd->appointment_date) : strtotime($opd->created_at);
            $doctorName = $opd->doctor ? $opd->doctor->name : 'N/A';

            $timeline[] = [
                'type' => 'OPD_VISIT',
                'badge' => 'OPD Visit',
                'badge_color' => 'bg-teal-100 text-teal-800 border-teal-200',
                'icon' => 'fas fa-stethoscope text-teal-600',
                'title' => "Out-Patient Consultation ({$opd->opd_no})",
                'description' => "Consultation with {$doctorName}." . ($opd->symptoms ? " Symptoms: {$opd->symptoms}" : "") . ($opd->standard_charge ? " | Fee: ₹{$opd->standard_charge}" : ""),
                'doctor' => $doctorName,
                'ref_no' => $opd->opd_no,
                'timestamp' => $opdTime,
                'date_str' => date('d M Y, h:i A', $opdTime),
                'link' => route('admin.opd.detail', $opd->id),
            ];
        }

        // Prescriptions
        foreach ($prescriptions as $p) {
            $pTime = strtotime($p->created_at);
            $doctorName = $p->doctor ? $p->doctor->name : 'Doctor';
            $medCount = $p->medicines ? $p->medicines->count() : 0;
            $medNames = $p->medicines ? $p->medicines->pluck('medicine_name')->filter()->take(3)->implode(', ') : '';

            $timeline[] = [
                'type' => 'PRESCRIPTION',
                'badge' => 'Prescription',
                'badge_color' => 'bg-purple-100 text-purple-800 border-purple-200',
                'icon' => 'fas fa-file-prescription text-purple-600',
                'title' => "Prescription Issued by {$doctorName}",
                'description' => "{$medCount} medicine(s) prescribed" . ($medNames ? ": {$medNames}..." : "."),
                'doctor' => $doctorName,
                'ref_no' => "Rx #{$p->id}",
                'timestamp' => $pTime,
                'date_str' => date('d M Y, h:i A', $pTime),
                'link' => null,
            ];
        }

        // Pathology Bills & Tests
        foreach ($pathologyBills as $pb) {
            $bill = $pb['bill'];
            $bTime = strtotime($bill->created_at);
            $testNames = collect($pb['tests'])->pluck('test_name')->filter()->implode(', ');

            $timeline[] = [
                'type' => 'PATHOLOGY',
                'badge' => 'Pathology / Lab',
                'badge_color' => 'bg-amber-100 text-amber-800 border-amber-200',
                'icon' => 'fas fa-vial text-amber-600',
                'title' => "Pathology Tests Ordered ({$bill->bill_no})",
                'description' => ($testNames ? "Tests: {$testNames} | " : "") . "Amount: ₹" . number_format($bill->amount, 2) . " (Paid: ₹" . number_format($bill->paid_amount, 2) . ")",
                'doctor' => null,
                'ref_no' => $bill->bill_no,
                'timestamp' => $bTime,
                'date_str' => date('d M Y, h:i A', $bTime),
                'link' => null,
            ];
        }

        // Medicine Bills
        foreach ($medicineBills as $mb) {
            $bill = $mb['bill'];
            $mTime = strtotime($bill->created_at);
            $medList = collect($mb['items'])->pluck('medicine_name')->filter()->take(3)->implode(', ');

            $timeline[] = [
                'type' => 'PHARMACY',
                'badge' => 'Pharmacy Bill',
                'badge_color' => 'bg-indigo-100 text-indigo-800 border-indigo-200',
                'icon' => 'fas fa-pills text-indigo-600',
                'title' => "Pharmacy Medicine Purchase ({$bill->bill_number})",
                'description' => ($medList ? "Medicines: {$medList}... | " : "") . "Total: ₹" . number_format($bill->net_amount, 2),
                'doctor' => null,
                'ref_no' => $bill->bill_number,
                'timestamp' => $mTime,
                'date_str' => date('d M Y, h:i A', $mTime),
                'link' => null,
            ];
        }

        // Payment Collections
        foreach ($paymentCollections as $pay) {
            $payTime = strtotime($pay->created_at);
            $timeline[] = [
                'type' => 'PAYMENT',
                'badge' => 'Payment Collected',
                'badge_color' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'icon' => 'fas fa-receipt text-emerald-600',
                'title' => "Payment Received: ₹" . number_format($pay->amount, 2),
                'description' => "Mode: {$pay->payment_method} | Type: {$pay->Payment_type} | Dept: {$pay->department_type}",
                'doctor' => null,
                'ref_no' => "Receipt #{$pay->id}",
                'timestamp' => $payTime,
                'date_str' => date('d M Y, h:i A', $payTime),
                'link' => null,
            ];
        }

        // Sort master timeline in reverse chronological order
        usort($timeline, fn($a, $b) => $b['timestamp'] <=> $a['timestamp']);

        return view('admin.patients.history', compact(
            'patient',
            'patientProfile',
            'ipdAdmissions',
            'opdVisits',
            'prescriptions',
            'pathologyBills',
            'medicineBills',
            'ipdVitals',
            'opdVitals',
            'progressNotes',
            'operations',
            'paymentCollections',
            'totalBilled',
            'totalPaid',
            'totalDue',
            'timeline'
        ));
    }
}