<?php

namespace App\Services;

use App\Models\User;
use App\Models\Patient;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Exception;

class PatientMergeService
{
    /**
     * Preview records that will be moved during merge
     */
    public function previewMerge(int $primaryUserId, int $duplicateUserId): array
    {
        if ($primaryUserId === $duplicateUserId) {
            throw new Exception("Primary and Duplicate patient cannot be the same.");
        }

        $primaryUser = User::findOrFail($primaryUserId);
        $duplicateUser = User::findOrFail($duplicateUserId);

        $primaryPatient = Patient::where('user_id', $primaryUserId)->first();
        $duplicatePatient = Patient::where('user_id', $duplicateUserId)->first();

        $tablesToReassign = [
            'ipd_patients' => 'patient_id',
            'opd_patients' => 'patient_id',
            'addmissions' => 'patient_id',
            'add_charges' => 'patient_id',
            'appointments' => 'patient_id',
            'bed_assigns' => 'patient_id',
            'billings' => 'patient_id',
            'diagnosis_tests' => 'patient_id',
            'documents' => 'patient',
            'ipd_investigations' => 'patient_id',
            'ipd_payments' => 'patient_id',
            'ipd_progress_notes' => 'patient_id',
            'ipd_vitals' => 'patient_id',
            'medication_administrations' => 'patient_id',
            'medicine_bills' => 'patient_id',
            'opd_diagnosis_tests' => 'patient_id',
            'opd_investigations' => 'patient_id',
            'opd_payments' => 'patient_id',
            'opd_progress_notes' => 'patient_id',
            'operations' => 'patient_id',
            'pathology_bills' => 'patient_id',
            'pathology_tests' => 'patient_id',
            'patient_cases' => 'patient_id',
            'patient_medications' => 'patient_id',
            'patient_vitals' => 'patient_id',
            'payment_collections' => 'patient_id',
            'prescriptions' => 'patient_id',
        ];

        $counts = [];
        $totalRecords = 0;

        foreach ($tablesToReassign as $table => $column) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $count = DB::table($table)->where($column, $duplicateUserId)->count();
                if ($count > 0) {
                    $counts[$table] = $count;
                    $totalRecords += $count;
                }
            }
        }

        return [
            'primary_user' => $primaryUser,
            'primary_patient' => $primaryPatient,
            'duplicate_user' => $duplicateUser,
            'duplicate_patient' => $duplicatePatient,
            'counts' => $counts,
            'total_records' => $totalRecords,
        ];
    }

    /**
     * Merge duplicate patient into primary patient
     */
    public function merge(int $primaryUserId, int $duplicateUserId): array
    {
        if ($primaryUserId === $duplicateUserId) {
            throw new Exception("Primary and Duplicate patient cannot be the same.");
        }

        return DB::transaction(function () use ($primaryUserId, $duplicateUserId) {
            $primaryUser = User::findOrFail($primaryUserId);
            $duplicateUser = User::findOrFail($duplicateUserId);

            $primaryPatient = Patient::where('user_id', $primaryUserId)->first();
            $duplicatePatient = Patient::where('user_id', $duplicateUserId)->first();

            if (!$primaryPatient) {
                throw new Exception("Primary user does not have a Patient/UHID record.");
            }

            // 1. Copy any missing profile information from duplicate to primary
            $fieldsToSync = [
                'dob', 'age', 'age_month', 'guardian_name', 'gender',
                'blood_group', 'marital_status', 'address', 'alternate_address',
                'remarks', 'allergies', 'adhar_number', 'phone', 'alternate_phone'
            ];

            $updatedFields = [];
            foreach ($fieldsToSync as $field) {
                if (empty($primaryUser->$field) && !empty($duplicateUser->$field)) {
                    $primaryUser->$field = $duplicateUser->$field;
                    $updatedFields[] = $field;
                }
            }
            if (!empty($updatedFields)) {
                $primaryUser->save();
            }

            // 2. Reassign all child records
            $tablesToReassign = [
                'ipd_patients' => 'patient_id',
                'opd_patients' => 'patient_id',
                'addmissions' => 'patient_id',
                'add_charges' => 'patient_id',
                'appointments' => 'patient_id',
                'bed_assigns' => 'patient_id',
                'billings' => 'patient_id',
                'diagnosis_tests' => 'patient_id',
                'documents' => 'patient',
                'ipd_investigations' => 'patient_id',
                'ipd_payments' => 'patient_id',
                'ipd_progress_notes' => 'patient_id',
                'ipd_vitals' => 'patient_id',
                'medication_administrations' => 'patient_id',
                'medicine_bills' => 'patient_id',
                'opd_diagnosis_tests' => 'patient_id',
                'opd_investigations' => 'patient_id',
                'opd_payments' => 'patient_id',
                'opd_progress_notes' => 'patient_id',
                'operations' => 'patient_id',
                'pathology_bills' => 'patient_id',
                'pathology_tests' => 'patient_id',
                'patient_cases' => 'patient_id',
                'patient_medications' => 'patient_id',
                'patient_vitals' => 'patient_id',
                'payment_collections' => 'patient_id',
                'prescriptions' => 'patient_id',
            ];

            $migratedCounts = [];
            foreach ($tablesToReassign as $table => $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    $affected = DB::table($table)
                        ->where($column, $duplicateUserId)
                        ->update([$column => $primaryUserId]);

                    if ($affected > 0) {
                        $migratedCounts[$table] = $affected;
                    }
                }
            }

            // 3. Update any explicit patient_unique_id (UHID) references in opd_patients
            if ($duplicatePatient && Schema::hasColumn('opd_patients', 'patient_unique_id')) {
                DB::table('opd_patients')
                    ->where('patient_unique_id', $duplicatePatient->patient_unique_id)
                    ->update(['patient_unique_id' => $primaryPatient->patient_unique_id]);
            }

            // 4. Delete the duplicate Patient entry
            if ($duplicatePatient) {
                $duplicatePatient->delete();
            }

            // 5. Delete duplicate User entry
            $duplicateUser->delete();

            return [
                'success' => true,
                'primary_user_id' => $primaryUserId,
                'primary_name' => $primaryUser->name,
                'primary_uhid' => $primaryPatient->patient_unique_id,
                'merged_counts' => $migratedCounts,
                'updated_fields' => $updatedFields,
            ];
        });
    }

    /**
     * Automatically scan and cluster potential duplicate patients in the system
     */
    public function getPotentialDuplicates(): array
    {
        $allPatients = DB::table('users')
            ->leftJoin('patients', 'users.id', '=', 'patients.user_id')
            ->where('users.role', 'Patient')
            ->select(
                'users.id',
                'users.name',
                'users.phone',
                'users.gender',
                'users.age',
                'users.address',
                'users.created_at',
                'patients.patient_unique_id as uhid'
            )
            ->orderBy('users.id', 'asc')
            ->get();

        $exactClusters = [];
        $assignedUserIds = [];

        $cleanStr = function($str) {
            return strtolower(trim(preg_replace('/[^a-zA-Z0-9]/', '', $str ?? '')));
        };

        // 1. Cluster by Same Phone + Same/Similar Name (Exact individual duplicate)
        $byPhone = $allPatients->groupBy(function($item) {
            return $item->phone ? trim($item->phone) : 'NO_PHONE';
        });

        foreach ($byPhone as $phone => $group) {
            if ($phone === 'NO_PHONE' || $phone === '0000000000' || strlen($phone) < 10) {
                continue;
            }

            // Sub-cluster by name within this phone
            $subClusters = [];
            foreach ($group as $p) {
                $cName = $cleanStr($p->name);
                $foundKey = null;
                foreach ($subClusters as $k => $c) {
                    $existingCName = $cleanStr($c['name']);
                    if ($cName === $existingCName || (!empty($cName) && soundex($cName) === soundex($existingCName))) {
                        $foundKey = $k;
                        break;
                    }
                }
                if ($foundKey !== null) {
                    $subClusters[$foundKey]['patients'][] = $p;
                } else {
                    $subClusters[] = [
                        'name' => $p->name,
                        'patients' => [$p]
                    ];
                }
            }

            foreach ($subClusters as $sc) {
                if (count($sc['patients']) > 1) {
                    $patientList = [];
                    foreach ($sc['patients'] as $row) {
                        $assignedUserIds[$row->id] = true;
                        $ipdCount = DB::table('ipd_patients')->where('patient_id', $row->id)->count();
                        $opdCount = DB::table('opd_patients')->where('patient_id', $row->id)->count();
                        $patientList[] = [
                            'id' => $row->id,
                            'name' => $row->name,
                            'phone' => $row->phone,
                            'gender' => $row->gender,
                            'age' => $row->age,
                            'address' => $row->address,
                            'created_at' => $row->created_at,
                            'uhid' => $row->uhid ?? 'No UHID',
                            'ipd_count' => $ipdCount,
                            'opd_count' => $opdCount,
                        ];
                    }

                    $exactClusters[] = [
                        'match_type' => 'SAME_PHONE_AND_NAME',
                        'is_high_match' => true,
                        'confidence_label' => 'High Probability (Same Name & Phone)',
                        'patient_name' => $sc['name'],
                        'phone' => $phone,
                        'primary_id' => $patientList[0]['id'],
                        'duplicate_id' => $patientList[1]['id'],
                        'primary_uhid' => $patientList[0]['uhid'],
                        'duplicate_uhid' => $patientList[1]['uhid'],
                        'patients' => $patientList,
                    ];
                }
            }
        }

        // 2. Cluster by Same Name + Different Phone (Same person who gave different numbers)
        $remaining = $allPatients->filter(fn($p) => !isset($assignedUserIds[$p->id]));
        $byNameOnly = $remaining->groupBy(fn($p) => $cleanStr($p->name));

        foreach ($byNameOnly as $cName => $nameGroup) {
            if (strlen($cName) >= 4 && $nameGroup->count() > 1) {
                $patientList = [];
                $addresses = [];
                $ages = [];

                foreach ($nameGroup as $row) {
                    $ipdCount = DB::table('ipd_patients')->where('patient_id', $row->id)->count();
                    $opdCount = DB::table('opd_patients')->where('patient_id', $row->id)->count();
                    $patientList[] = [
                        'id' => $row->id,
                        'name' => $row->name,
                        'phone' => $row->phone ?: 'No Phone',
                        'gender' => $row->gender,
                        'age' => $row->age,
                        'address' => $row->address,
                        'created_at' => $row->created_at,
                        'uhid' => $row->uhid ?? 'No UHID',
                        'ipd_count' => $ipdCount,
                        'opd_count' => $opdCount,
                    ];
                    if (!empty($row->address)) {
                        $addresses[] = strtolower($row->address);
                    }
                    if (!empty($row->age)) {
                        $ages[] = (int)$row->age;
                    }
                }

                // Check demographic correlation (address or age)
                $hasAddressMatch = false;
                if (count($addresses) >= 2) {
                    $words0 = array_filter(preg_split('/[\s,]+/', $addresses[0]), fn($w) => strlen($w) >= 3);
                    for ($i = 1; $i < count($addresses); $i++) {
                        $wordsI = array_filter(preg_split('/[\s,]+/', $addresses[$i]), fn($w) => strlen($w) >= 3);
                        if (!empty(array_intersect($words0, $wordsI))) {
                            $hasAddressMatch = true;
                            break;
                        }
                    }
                }

                $hasAgeMatch = false;
                if (count($ages) >= 2) {
                    $ageDiff = abs($ages[0] - $ages[1]);
                    if ($ageDiff <= 3) {
                        $hasAgeMatch = true;
                    }
                }

                $isHigh = ($hasAddressMatch || $hasAgeMatch);
                $confLabel = $isHigh
                    ? 'High Probability (Same Name & Similar Address/Age)'
                    : 'Potential Match (Same Name, Different Details)';

                $exactClusters[] = [
                    'match_type' => 'SAME_NAME_DIFFERENT_PHONE',
                    'is_high_match' => $isHigh,
                    'confidence_label' => $confLabel,
                    'patient_name' => $nameGroup->first()->name,
                    'phone' => $nameGroup->pluck('phone')->filter()->unique()->implode(', ') ?: 'No Phone',
                    'primary_id' => $patientList[0]['id'],
                    'duplicate_id' => $patientList[1]['id'],
                    'primary_uhid' => $patientList[0]['uhid'],
                    'duplicate_uhid' => $patientList[1]['uhid'],
                    'patients' => $patientList,
                ];
            }
        }

        // Sort by is_high_match first, then same phone, then patient count
        usort($exactClusters, function ($a, $b) {
            if ($a['is_high_match'] !== $b['is_high_match']) {
                return $b['is_high_match'] <=> $a['is_high_match'];
            }
            if ($a['match_type'] !== $b['match_type']) {
                return $a['match_type'] === 'SAME_PHONE_AND_NAME' ? -1 : 1;
            }
            return count($b['patients']) <=> count($a['patients']);
        });

        return $exactClusters;
    }
}
