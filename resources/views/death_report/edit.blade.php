@extends('layouts.admin')
@section('title', 'Edit Death Certificate - ' . $report->reg_no)

@push('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <style>
        .select2-container .select2-selection--single { height: 42px; border: 1px solid #d1d5db; border-radius: 0.5rem; display: flex; align-items: center; }
        .select2-container--default .select2-selection--single .select2-selection__arrow { top: 8px; }
    </style>
@endpush

@section('content')
<div class="max-w-4xl mx-auto bg-white rounded-xl shadow-sm border p-6 mt-6">
    <div class="flex justify-between items-center mb-6 border-b pb-4">
        <div>
            <h2 class="text-xl font-bold text-gray-800">Edit / Correct Death Certificate</h2>
            <p class="text-xs text-gray-500 mt-1">Certificate Number: <span class="font-bold text-red-600 font-mono">{{ $report->reg_no }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.death_report.print', $report->id) }}" target="_blank"
               class="px-3 py-1.5 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-xs font-semibold flex items-center shadow-xs">
                <i class="ph ph-printer mr-1.5 text-blue-600"></i> Print Current
            </a>
            <a href="{{ route('admin.death_report.index') }}" class="px-3 py-1.5 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 text-xs font-semibold flex items-center shadow-xs">
                <i class="ph ph-arrow-left mr-1.5"></i> Back to List
            </a>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 shadow-sm text-sm">
            <div class="flex items-center font-bold mb-1">
                <i class="ph ph-warning-circle text-red-500 text-lg mr-2"></i> Please correct the errors below:
            </div>
            <ul class="list-disc pl-6">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('admin.death_report.update', $report->id) }}" method="POST">
        @csrf
        @method('PUT')
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            
            {{-- Certificate / Registration Number --}}
            <div class="md:col-span-2 p-3.5 bg-red-50/40 rounded-lg border border-red-200">
                <label class="block text-sm font-bold text-gray-700 mb-1">Certificate / Reg No. *</label>
                <input type="text" name="reg_no" id="reg_no" value="{{ old('reg_no', $report->reg_no) }}" required 
                       class="w-full border-gray-300 rounded-lg p-2.5 font-mono font-bold text-red-700 bg-white shadow-sm focus:ring-red-500 focus:border-red-500">
                <p class="text-xs text-gray-500 mt-1">Unique death registration number.</p>
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 mb-1">Select IPD Patient (Optional)</label>
                <select name="ipd_patient_id" id="ipdSelect" class="w-full">
                    <option value="">-- Manual Entry --</option>
                    @foreach ($patients as $p)
                        <option value="{{ $p->id }}" 
                            {{ (old('ipd_patient_id', $report->ipd_patient_id) == $p->id) ? 'selected' : '' }}
                            data-name="{{ $p->patient->name }}"
                            data-gender="{{ ucfirst($p->patient->gender) }}"
                            data-address="{{ $p->patient->address }}">
                            {{ $p->patient->name }} (IPD: {{ $p->ipd_no }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Patient's Name *</label>
                <input type="text" name="patient_name" id="patientName" value="{{ old('patient_name', $report->patient_name) }}" required class="w-full border rounded-lg p-2.5">
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Gender *</label>
                <select name="gender" id="gender" class="w-full border rounded-lg p-2.5">
                    <option value="Male" {{ old('gender', $report->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                    <option value="Female" {{ old('gender', $report->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                    <option value="Other" {{ old('gender', $report->gender) == 'Other' ? 'selected' : '' }}>Other</option>
                </select>
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Date of Death *</label>
                <input type="date" name="death_date" value="{{ old('death_date', $report->death_date) }}" required class="w-full border rounded-lg p-2.5">
            </div>

            <div>
                <label class="block text-sm font-bold text-gray-700 mb-1">Time of Death *</label>
                <input type="time" name="death_time" value="{{ old('death_time', $report->death_time) }}" required class="w-full border rounded-lg p-2.5">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 mb-1">Cause of Death *</label>
                <input type="text" name="cause_of_death" value="{{ old('cause_of_death', $report->cause_of_death) }}" placeholder="e.g. Cardiac Arrest" required class="w-full border rounded-lg p-2.5">
            </div>

            <div class="md:col-span-2">
                <label class="block text-sm font-bold text-gray-700 mb-1">Address</label>
                <textarea name="address" id="address" rows="2" class="w-full border rounded-lg p-2.5">{{ old('address', $report->address) }}</textarea>
            </div>
        </div>

        <div class="flex justify-end gap-3 pt-4 border-t">
            <a href="{{ route('admin.death_report.index') }}" class="px-6 py-2 border rounded-lg hover:bg-gray-50 text-sm">Cancel</a>
            <button type="submit" class="px-6 py-2 bg-red-600 text-white font-bold rounded-lg hover:bg-red-700 text-sm shadow-md">Save Changes</button>
        </div>
    </form>
</div>
@endsection

@push('js')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $('#ipdSelect').select2({ placeholder: "Search Patient...", allowClear: true, width: '100%' });

    $('#ipdSelect').on('select2:select', function (e) {
        var data = e.params.data.element;
        if (data) {
            $('#patientName').val($(data).data('name'));
            $('#gender').val($(data).data('gender'));
            $('#address').val($(data).data('address'));
        }
    });
</script>
@endpush
