@extends('layouts.admin')
@section('title', 'Edit Birth Certificate - ' . $report->reg_no)

@section('content')
<div class="min-h-screen bg-gray-50 p-6 font-sans">
    
    <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Edit / Correct Birth Certificate</h1>
            <p class="text-sm text-gray-500">Update or correct details for registration number: <span class="font-bold text-blue-600">{{ $report->reg_no }}</span></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="{{ route('admin.birth_report.print', $report->id) }}" target="_blank"
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition-colors shadow-sm text-sm">
                <i class="ph ph-printer mr-2 text-lg text-blue-600"></i> Print Current
            </a>
            <a href="{{ route('admin.birth_report.index') }}" 
               class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50 font-medium transition-colors shadow-sm text-sm">
                <i class="ph ph-arrow-left mr-2 text-lg"></i> Back to List
            </a>
        </div>
    </div>

    {{-- Validation Errors --}}
    @if ($errors->any())
        <div class="max-w-5xl mx-auto mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 shadow-sm">
            <div class="flex items-center font-bold mb-1">
                <i class="ph ph-warning-circle text-red-500 text-lg mr-2"></i> Please correct the errors below:
            </div>
            <ul class="list-disc pl-6 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="max-w-5xl mx-auto bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        
        <div class="bg-gradient-to-r from-amber-600 to-orange-700 px-6 py-4 border-b border-amber-800 flex justify-between items-center">
            <h2 class="text-white text-lg font-semibold flex items-center">
                <i class="ph ph-pencil-simple mr-2 text-xl"></i> Edit Birth Certificate Details
            </h2>
            <span class="bg-white/20 text-white text-xs px-3 py-1 rounded-full font-mono font-bold">
                {{ $report->reg_no }}
            </span>
        </div>

        <form action="{{ route('admin.birth_report.update', $report->id) }}" method="POST" class="p-6 md:p-8">
            @csrf
            @method('PUT')

            {{-- Registration No --}}
            <div class="mb-8 p-4 bg-amber-50/50 rounded-lg border border-amber-200">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-center">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">
                            Certificate / Registration No. <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="reg_no" id="reg_no" value="{{ old('reg_no', $report->reg_no) }}" required
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-amber-500 focus:border-amber-500 py-2 px-3 text-sm font-mono font-bold text-blue-700 bg-white">
                        <p class="text-xs text-gray-500 mt-1">Unique registration number printed on the certificate.</p>
                    </div>
                    <div>
                        <span class="block text-xs font-semibold text-gray-500 uppercase">Original Issue Date</span>
                        <span class="text-sm font-medium text-gray-800">
                            {{ $report->issue_date ? date('d M Y, h:i A', strtotime($report->issue_date)) : ($report->created_at ? date('d M Y, h:i A', strtotime($report->created_at)) : 'N/A') }}
                        </span>
                    </div>
                </div>
            </div>
            
            {{-- Parent Details --}}
            <div class="mb-8">
                <h3 class="text-gray-800 font-bold text-base mb-4 flex items-center border-b pb-2">
                    <i class="ph ph-users text-blue-600 mr-2 text-lg"></i> Parent Details
                </h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-1">Select IPD Mother (Optional)</label>
                        <div class="relative">
                            <select name="ipd_patient_id" id="ipdSelect" 
                                    class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 py-2.5 pl-3 pr-10 text-sm bg-gray-50 focus:bg-white transition-colors cursor-pointer">
                                <option value="">-- Manual Entry / External Patient --</option>
                                @foreach ($patients as $p)
                                    <option value="{{ $p->id }}" 
                                        {{ (old('ipd_patient_id', $report->ipd_patient_id) == $p->id) ? 'selected' : '' }}
                                        data-mother="{{ $p->patient->name }}"
                                        data-father="{{ $p->guardian_name }}" 
                                        data-address="{{ $p->patient->address }}">
                                        {{ $p->patient->name }} (IPD: {{ $p->ipd_no }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
                                <i class="ph ph-caret-down text-gray-500"></i>
                            </div>
                        </div>
                        <p class="text-xs text-gray-500 mt-1 flex items-center">
                            <i class="ph ph-info mr-1 text-blue-500"></i> Select to re-populate Mother & Father details from IPD admission.
                        </p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Mother's Name <span class="text-red-500">*</span></label>
                        <input type="text" name="mother_name" id="motherName" value="{{ old('mother_name', $report->mother_name) }}" required placeholder="Enter mother's full name"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 py-2 px-3 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Father's Name <span class="text-red-500">*</span></label>
                        <input type="text" name="father_name" id="fatherName" value="{{ old('father_name', $report->father_name) }}" required placeholder="Enter father's full name"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-blue-500 focus:border-blue-500 py-2 px-3 text-sm">
                    </div>
                </div>
            </div>

            {{-- Child Information --}}
            <div class="mb-8">
                <h3 class="text-gray-800 font-bold text-base mb-4 flex items-center border-b pb-2">
                    <i class="ph ph-baby text-pink-600 mr-2 text-lg"></i> Child Information
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-gray-700 mb-1">Child Name (Optional)</label>
                        <input type="text" name="child_name" value="{{ old('child_name', $report->child_name) }}" placeholder="Leave blank if not named yet"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-pink-500 focus:border-pink-500 py-2 px-3 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Gender <span class="text-red-500">*</span></label>
                        <select name="gender" required class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-pink-500 focus:border-pink-500 py-2 px-3 bg-white text-sm">
                            <option value="Male" {{ old('gender', $report->gender) == 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ old('gender', $report->gender) == 'Female' ? 'selected' : '' }}>Female</option>
                            <option value="Other" {{ old('gender', $report->gender) == 'Other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Date of Birth <span class="text-red-500">*</span></label>
                        <input type="date" name="birth_date" value="{{ old('birth_date', $report->birth_date) }}" required
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-pink-500 focus:border-pink-500 py-2 px-3 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Time of Birth <span class="text-red-500">*</span></label>
                        <input type="time" name="birth_time" value="{{ old('birth_time', $report->birth_time) }}" required
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-pink-500 focus:border-pink-500 py-2 px-3 text-sm">
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1">Weight <span class="text-gray-400 font-normal text-xs">(e.g. 3.2 Kg)</span></label>
                        <input type="text" name="weight" value="{{ old('weight', $report->weight) }}" placeholder="2.5 Kg"
                               class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-pink-500 focus:border-pink-500 py-2 px-3 text-sm">
                    </div>
                </div>
            </div>

            {{-- Location Details --}}
            <div class="mb-8">
                <h3 class="text-gray-800 font-bold text-base mb-4 flex items-center border-b pb-2">
                    <i class="ph ph-map-pin text-green-600 mr-2 text-lg"></i> Location Details
                </h3>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-1">Address</label>
                    <textarea name="address" id="address" rows="3" placeholder="Full permanent address..."
                              class="w-full border-gray-300 rounded-lg shadow-sm focus:ring-green-500 focus:border-green-500 py-2 px-3 text-sm">{{ old('address', $report->address) }}</textarea>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-100">
                <a href="{{ route('admin.birth_report.index') }}" class="px-6 py-2.5 border border-gray-300 rounded-lg text-gray-700 font-medium hover:bg-gray-50 transition-colors text-sm">
                    Cancel
                </a>
                <button type="submit" class="px-6 py-2.5 bg-amber-600 text-white rounded-lg font-bold shadow-md hover:bg-amber-700 hover:shadow-lg transition-all transform active:scale-95 flex items-center text-sm">
                    <i class="ph ph-check-circle text-lg mr-2"></i> Save Changes
                </button>
            </div>

        </form>
    </div>
</div>
@endsection

@push('js')
<script>
    document.getElementById('ipdSelect').addEventListener('change', function() {
        const option = this.options[this.selectedIndex];
        if (option.value) {
            document.getElementById('motherName').value = option.getAttribute('data-mother') || '';
            document.getElementById('fatherName').value = option.getAttribute('data-father') || '';
            document.getElementById('address').value = option.getAttribute('data-address') || '';
        }
    });
</script>
@endpush
