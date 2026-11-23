@extends('layouts.admin')
@section('title', 'Merge Duplicate Patients')

@section('content')
@push('css')
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-6xl mx-auto space-y-6">
            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="px-4 py-3 rounded-lg bg-green-50 text-green-800 border border-green-200 flex items-center shadow-sm">
                    <svg class="w-5 h-5 mr-2 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-lg bg-red-50 text-red-800 border border-red-200 flex items-center shadow-sm">
                    <svg class="w-5 h-5 mr-2 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="px-4 py-3 rounded-lg bg-red-50 text-red-800 border border-red-200 shadow-sm">
                    <ul class="list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Page Header --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-gray-800 flex items-center">
                        <i class="fas fa-code-branch mr-3 text-amber-600"></i>
                        Merge Duplicate Patients
                    </h2>
                    <p class="text-sm text-gray-600 mt-1">
                        Identify potential duplicates automatically and safely consolidate patient records into a single master profile and UHID.
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.users.user_list', ['name' => 'Patient']) }}" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 shadow-sm transition-colors">
                        <svg class="-ml-1 mr-2 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                        </svg>
                        Back to Patients
                    </a>
                </div>
            </div>

            {{-- SECTION 1: Automatic System Duplicate Detection --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex flex-col md:flex-row justify-between items-start md:items-center gap-3">
                    <div>
                        <h3 class="text-lg font-bold text-gray-800 flex items-center">
                            <i class="fas fa-search-plus mr-2 text-indigo-600"></i>
                            System Detected Potential Duplicates
                            <span class="ml-2 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">
                                {{ count($detectedDuplicates) }} Groups Found
                            </span>
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Patients sharing the same mobile number. Click <strong>"Select for Merge"</strong> to automatically prepare them for consolidation.
                        </p>
                    </div>

                    <div class="flex items-center gap-2 w-full md:w-auto">
                        <input type="text" id="filter_detected_input" placeholder="Quick filter by name or phone..." class="text-xs px-3 py-1.5 border border-gray-300 rounded-md focus:ring-1 focus:ring-indigo-500 focus:border-indigo-500 w-full md:w-64">
                    </div>
                </div>

                {{-- Filter Tabs --}}
                @php
                    $highCount = collect($detectedDuplicates)->where('is_high_match', true)->count();
                    $allCount = count($detectedDuplicates);
                @endphp
                <div class="px-6 pt-3 border-b border-gray-200 bg-white flex space-x-4 text-xs font-medium">
                    <button type="button" class="tab-btn pb-2 border-b-2 border-indigo-600 text-indigo-600 font-bold" data-tab="high">
                        High Confidence Duplicates ({{ $highCount }})
                    </button>
                    <button type="button" class="tab-btn pb-2 border-b-2 border-transparent text-gray-500 hover:text-gray-700" data-tab="all">
                        All Detected Potential Duplicates ({{ $allCount }})
                    </button>
                </div>

                {{-- Detected Duplicates List --}}
                <div class="p-6 max-h-[520px] overflow-y-auto space-y-4" id="detected_duplicates_container">
                    @forelse ($detectedDuplicates as $dup)
                        <div class="duplicate-group-card border rounded-lg p-4 transition-all {{ $dup['is_high_match'] ? 'border-amber-300 bg-amber-50/25' : 'border-gray-200 bg-white' }}"
                             data-high="{{ $dup['is_high_match'] ? '1' : '0' }}"
                             data-search="{{ strtolower($dup['patient_name'] . ' ' . $dup['phone'] . ' ' . implode(' ', array_column($dup['patients'], 'name')) . ' ' . implode(' ', array_column($dup['patients'], 'uhid'))) }}">
                            
                            {{-- Group Header --}}
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center pb-3 border-b border-gray-200 gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-gray-900 text-sm flex items-center">
                                        <i class="fas fa-user-circle mr-1.5 text-indigo-600"></i>
                                        {{ $dup['patient_name'] }}
                                    </span>
                                    <span class="text-xs text-gray-500 flex items-center bg-gray-100 px-2 py-0.5 rounded">
                                        <i class="fas fa-phone-alt mr-1 text-gray-400"></i>
                                        {{ $dup['phone'] }}
                                    </span>
                                    @if ($dup['match_type'] === 'SAME_PHONE_AND_NAME')
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-red-100 text-red-800 border border-red-200">
                                            <i class="fas fa-shield-alt mr-1 text-red-500"></i> High Confidence (Same Name & Phone)
                                        </span>
                                    @elseif ($dup['is_high_match'])
                                        <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                            <i class="fas fa-exclamation-triangle mr-1 text-amber-500"></i> High Confidence (Same Name & Similar Address/Age)
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded text-[11px] font-medium bg-blue-50 text-blue-800 border border-blue-200">
                                            <i class="fas fa-info-circle mr-1 text-blue-500"></i> Potential Match (Same Name, Different Details)
                                        </span>
                                    @endif
                                </div>
                                <span class="text-xs font-medium text-gray-500 bg-white px-2 py-0.5 rounded border border-gray-200">
                                    {{ count($dup['patients']) }} Duplicate Profiles Found
                                </span>
                            </div>

                            {{-- Patients in Group --}}
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 mt-3">
                                @foreach ($dup['patients'] as $idx => $p)
                                    <div class="p-3 rounded-md bg-white border {{ $idx === 0 ? 'border-green-300 ring-1 ring-green-100' : 'border-gray-200' }} shadow-2xs flex flex-col justify-between">
                                        <div>
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <span class="font-bold text-gray-900 text-sm">{{ $p['name'] }}</span>
                                                    <span class="ml-1 text-purple-700 font-semibold text-xs">({{ $p['uhid'] }})</span>
                                                </div>
                                                <span class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded {{ $idx === 0 ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700' }}">
                                                    {{ $idx === 0 ? 'Master (Oldest)' : 'Duplicate #' . $idx }}
                                                </span>
                                            </div>
                                            <div class="text-xs text-gray-600 mt-1 flex flex-wrap gap-x-2">
                                                <span>{{ $p['gender'] ?? 'N/A' }}{{ $p['age'] ? ', ' . $p['age'] . ' yrs' : '' }}</span>
                                                @if (!empty($p['phone']) && $p['phone'] !== 'No Phone')
                                                    <span>• <i class="fas fa-phone text-[10px] text-gray-400"></i> {{ $p['phone'] }}</span>
                                                @endif
                                            </div>
                                            @if (!empty($p['address']))
                                                <div class="text-xs text-gray-500 mt-1">
                                                    <i class="fas fa-map-marker-alt text-[10px] text-gray-400 mr-0.5"></i> {{ Str::limit($p['address'], 35) }}
                                                </div>
                                            @endif
                                            <div class="text-[11px] text-gray-500 mt-1.5 pt-1.5 border-t border-gray-100 flex justify-between">
                                                <span>Reg: {{ date('d-M-Y', strtotime($p['created_at'])) }}</span>
                                                <span class="font-medium text-gray-700">OPD: {{ $p['opd_count'] }} | IPD: {{ $p['ipd_count'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Quick Merge Action Bar --}}
                            @if (count($dup['patients']) >= 2)
                                <div class="mt-3 pt-2 border-t border-gray-200 flex flex-wrap justify-end gap-2">
                                    @if (count($dup['patients']) == 2)
                                        <button type="button"
                                            class="btn-select-merge inline-flex items-center px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded shadow-xs transition-colors"
                                            data-primary-id="{{ $dup['patients'][0]['id'] }}"
                                            data-duplicate-id="{{ $dup['patients'][1]['id'] }}">
                                            <i class="fas fa-compress-arrows-alt mr-1.5"></i>
                                            Select for Merge (Keep {{ $dup['patients'][0]['uhid'] }})
                                        </button>
                                    @else
                                        @for ($i = 1; $i < count($dup['patients']); $i++)
                                            <button type="button"
                                                class="btn-select-merge inline-flex items-center px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded shadow-xs transition-colors"
                                                data-primary-id="{{ $dup['patients'][0]['id'] }}"
                                                data-duplicate-id="{{ $dup['patients'][$i]['id'] }}">
                                                <i class="fas fa-compress-arrows-alt mr-1.5"></i>
                                                Merge {{ $dup['patients'][$i]['uhid'] }} into Master ({{ $dup['patients'][0]['uhid'] }})
                                            </button>
                                        @endfor
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-8 text-gray-500 text-sm">
                            <i class="fas fa-check-circle text-green-500 text-3xl mb-2"></i>
                            <p>No duplicate patient records detected in the system.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            {{-- SECTION 2: Patient Merge Consolidation Console --}}
            <div id="merge_console_section" class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
                    <h3 class="text-lg font-bold text-gray-800 flex items-center">
                        <i class="fas fa-sliders-h mr-2 text-purple-600"></i>
                        Patient Merge & Consolidation Console
                    </h3>
                    <p class="text-xs text-gray-500 mt-0.5">
                        Select Primary Patient (record to retain) and Duplicate Patient (record to merge and remove).
                    </p>
                </div>

                {{-- Merge Guide Info --}}
                <div class="p-4 bg-blue-50 border-b border-blue-200 text-xs text-blue-900 flex items-start gap-3">
                    <i class="fas fa-info-circle text-blue-600 text-base mt-0.5 flex-shrink-0"></i>
                    <div>
                        <p class="font-semibold mb-0.5">How Does Patient Merge Work?</p>
                        <p>
                            • <strong>Primary Patient (Master):</strong> Retains its original <strong>UHID</strong> and master profile.<br>
                            • <strong>Duplicate Patient:</strong> All associated <strong>IPD admissions, OPD visits, Bills, Payments, Prescriptions, Bed assignments, Vitals, and Medications</strong> are cleanly migrated to the Primary Patient.<br>
                            • Once merged, the duplicate profile is removed to prevent fragmented patient history.
                        </p>
                    </div>
                </div>

                {{-- Merge Form --}}
                <form id="mergeForm" action="{{ route('admin.users.merge_action') }}" method="POST" class="p-6">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        {{-- Primary Patient Selection --}}
                        <div class="p-4 bg-green-50/60 border-2 border-green-300 rounded-lg">
                            <label class="block text-sm font-bold text-green-900 mb-1">
                                1. Primary Patient (Master - Retain UHID) <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-green-700 mb-3">This record and its UHID will be preserved as the master profile.</p>
                            <select name="primary_id" id="primary_id" class="w-full" required>
                                <option value="">Search by Name, Phone, or UHID</option>
                                @foreach ($patients as $p)
                                    <option value="{{ $p->id }}" {{ old('primary_id') == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }} | {{ $p->phone ? $p->phone : 'No Phone' }} | ({{ $p->uhid ?? 'No UHID' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Duplicate Patient Selection --}}
                        <div class="p-4 bg-red-50/60 border-2 border-red-300 rounded-lg">
                            <label class="block text-sm font-bold text-red-900 mb-1">
                                2. Duplicate Patient (To Merge & Remove) <span class="text-red-500">*</span>
                            </label>
                            <p class="text-xs text-red-700 mb-3">All clinical history and bills from this profile will be merged into Primary Patient.</p>
                            <select name="duplicate_id" id="duplicate_id" class="w-full" required>
                                <option value="">Search by Name, Phone, or UHID</option>
                                @foreach ($patients as $p)
                                    <option value="{{ $p->id }}" {{ old('duplicate_id') == $p->id ? 'selected' : '' }}>
                                        {{ $p->name }} | {{ $p->phone ? $p->phone : 'No Phone' }} | ({{ $p->uhid ?? 'No UHID' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- Dynamic Merge Preview Card --}}
                    <div id="merge_preview_card" class="mt-6 p-4 bg-gray-50 border border-gray-300 rounded-lg hidden">
                        <h4 class="font-bold text-gray-800 text-sm mb-2 flex items-center">
                            <i class="fas fa-clipboard-check mr-2 text-purple-600"></i>
                            Records Summary to be Migrated:
                        </h4>
                        <div id="records_badge_container" class="flex flex-wrap gap-2 mb-3"></div>
                        <div class="text-xs text-gray-700 font-medium" id="total_records_text"></div>
                    </div>

                    {{-- Actions --}}
                    <div class="mt-6 flex justify-end">
                        <button type="submit" id="submitMergeBtn" class="px-6 py-2.5 bg-amber-600 text-white font-medium rounded-md hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-500 shadow-md flex items-center transition-colors">
                            <i class="fas fa-code-branch mr-2"></i>
                            Execute Patient Merge
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</body>
@endsection

@push('js')
<script src="{{ asset('assets/js/jquery-3.6.0.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        $('#primary_id, #duplicate_id').select2({
            placeholder: 'Search by Name, Phone, or UHID',
            allowClear: true,
            width: '100%'
        });

        // Tab filter for detected duplicates
        $('.tab-btn').on('click', function() {
            $('.tab-btn').removeClass('border-indigo-600 text-indigo-600 font-bold')
                           .addClass('border-transparent text-gray-500');
            $(this).removeClass('border-transparent text-gray-500')
                   .addClass('border-indigo-600 text-indigo-600 font-bold');

            let tab = $(this).data('tab');
            if (tab === 'high') {
                $('.duplicate-group-card').each(function() {
                    if ($(this).data('high') == '1') {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            } else {
                $('.duplicate-group-card').show();
            }
        });

        // Trigger initial tab filter (default to High confidence)
        $('.tab-btn[data-tab="high"]').trigger('click');

        // Quick filter search
        $('#filter_detected_input').on('keyup input', function() {
            let q = $(this).val().toLowerCase().trim();
            let activeTab = $('.tab-btn.border-indigo-600').data('tab');

            $('.duplicate-group-card').each(function() {
                let text = $(this).data('search');
                let isHigh = $(this).data('high') == '1';

                let tabMatch = (activeTab === 'all' || isHigh);
                let textMatch = (!q || text.indexOf(q) !== -1);

                if (tabMatch && textMatch) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Handle "Select for Merge" quick button
        $('.btn-select-merge').on('click', function() {
            let primaryId = $(this).data('primary-id');
            let duplicateId = $(this).data('duplicate-id');

            $('#primary_id').val(primaryId).trigger('change');
            $('#duplicate_id').val(duplicateId).trigger('change');

            // Scroll down to the merge console
            document.getElementById('merge_console_section').scrollIntoView({ behavior: 'smooth' });
        });

        function fetchPreview() {
            let primaryId = $('#primary_id').val();
            let duplicateId = $('#duplicate_id').val();

            if (!primaryId || !duplicateId) {
                $('#merge_preview_card').addClass('hidden');
                return;
            }

            if (primaryId === duplicateId) {
                alert('Primary and Duplicate patient cannot be the same!');
                $('#duplicate_id').val('').trigger('change');
                return;
            }

            $.get("{{ route('admin.users.merge_preview') }}", { primary_id: primaryId, duplicate_id: duplicateId }, function(res) {
                if (res.success) {
                    let badges = '';
                    if (Object.keys(res.counts).length > 0) {
                        for (let table in res.counts) {
                            let cleanTableName = table.replace(/_/g, ' ').toUpperCase();
                            badges += `<span class="px-2.5 py-1 bg-purple-100 text-purple-800 rounded text-xs font-semibold">${cleanTableName}: ${res.counts[table]}</span>`;
                        }
                    } else {
                        badges = '<span class="text-gray-500 text-xs">No dependent clinical records found (patient profile details will be merged).</span>';
                    }
                    $('#records_badge_container').html(badges);
                    $('#total_records_text').html(`A total of <strong>${res.total_records}</strong> record(s) will be transferred from <em>${res.duplicate_name} (${res.duplicate_uhid})</em> into <strong>${res.primary_name} (${res.primary_uhid})</strong>.`);
                    $('#merge_preview_card').removeClass('hidden');
                } else {
                    $('#merge_preview_card').addClass('hidden');
                }
            }).fail(function() {
                $('#merge_preview_card').addClass('hidden');
            });
        }

        $('#primary_id, #duplicate_id').on('change', function() {
            fetchPreview();
        });

        $('#mergeForm').on('submit', function(e) {
            let primaryText = $('#primary_id option:selected').text().trim();
            let duplicateText = $('#duplicate_id option:selected').text().trim();

            if (!confirm(`CONFIRM PATIENT MERGE:\n\nDuplicate Patient:\n"${duplicateText}"\n\nwill be merged into Primary Patient:\n"${primaryText}"\n\nAll clinical records, OPD visits, IPD admissions, bills, and prescriptions will be migrated to the Primary UHID, and the duplicate profile will be deleted.\n\nAre you sure you want to proceed?`)) {
                e.preventDefault();
            }
        });
    });
</script>
@endpush
