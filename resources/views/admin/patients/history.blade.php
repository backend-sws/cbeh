@extends('layouts.admin')
@section('title', 'Patient Medical History - ' . $patient->name)

@section('content')
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-7xl mx-auto space-y-6">

            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="px-4 py-3 rounded-lg bg-green-50 text-green-800 border border-green-200 flex items-center shadow-sm">
                    <i class="fas fa-check-circle text-green-500 mr-2 text-lg"></i>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="px-4 py-3 rounded-lg bg-red-50 text-red-800 border border-red-200 flex items-center shadow-sm">
                    <i class="fas fa-exclamation-circle text-red-500 mr-2 text-lg"></i>
                    {{ session('error') }}
                </div>
            @endif

            {{-- MASTER HEADER: Patient Demographics & Profile Summary --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                <div class="bg-gradient-to-r from-indigo-700 via-indigo-800 to-purple-800 p-6 text-white">
                    <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                        
                        {{-- Left: Patient Identity --}}
                        <div class="flex items-start sm:items-center space-x-4">
                            <div class="h-16 w-16 sm:h-20 sm:w-20 rounded-full bg-white/20 border-2 border-white flex items-center justify-center text-white font-bold text-2xl flex-shrink-0 shadow-inner">
                                @if (!empty($patient->image))
                                    <img src="{{ asset('avatar/' . $patient->image) }}" alt="{{ $patient->name }}" class="h-full w-full rounded-full object-cover">
                                @else
                                    {{ strtoupper(substr($patient->name, 0, 2)) }}
                                @endif
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">{{ $patient->name }}</h1>
                                    @php $displayUhid = $patient->uhid ?: ($patientProfile->patient_unique_id ?? 'No UHID'); @endphp
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-mono font-bold bg-amber-400 text-amber-950 shadow-sm" id="uhid_badge_container">
                                        <i class="fas fa-id-badge mr-1.5"></i>
                                        <span id="uhid_text">{{ $displayUhid }}</span>
                                        <button type="button" onclick="copyUhid('{{ $displayUhid }}')" class="ml-2 hover:text-black focus:outline-none" title="Copy UHID">
                                            <i class="far fa-copy text-xs"></i>
                                        </button>
                                    </span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-indigo-100 mt-2">
                                    <span><i class="fas fa-venus-mars mr-1 text-indigo-300"></i>{{ $patient->gender ?: 'N/A' }}</span>
                                    <span>•</span>
                                    <span><i class="fas fa-birthday-cake mr-1 text-indigo-300"></i>{{ $patient->age ? $patient->age . ' yrs' : 'Age N/A' }}</span>
                                    <span>•</span>
                                    <span><i class="fas fa-phone-alt mr-1 text-indigo-300"></i>{{ $patient->phone ?: 'No Phone' }}</span>
                                    @if (!empty($patient->blood_group))
                                        <span>•</span>
                                        <span class="bg-red-500/30 px-2 py-0.5 rounded font-semibold"><i class="fas fa-tint mr-1 text-red-300"></i>{{ $patient->blood_group }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Right: Quick Action Buttons --}}
                        <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                            <a href="{{ route('admin.opd.add') }}" class="inline-flex items-center px-3 py-2 bg-white/10 hover:bg-white/20 border border-white/20 rounded-lg text-xs font-semibold text-white shadow-xs backdrop-blur-xs transition-colors">
                                <i class="fas fa-stethoscope mr-1.5"></i> New OPD Visit
                            </a>
                            <a href="{{ route('admin.ipd.add', ['patient_id' => $patient->id, 'uhid' => $displayUhid]) }}" class="inline-flex items-center px-3 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-xs font-semibold shadow-xs transition-colors">
                                <i class="fas fa-procedures mr-1.5"></i> Admit to IPD
                            </a>
                            <a href="{{ route('admin.users.edit', ['name' => 'Patient', 'id' => $patient->id]) }}" class="inline-flex items-center px-3 py-2 bg-white text-gray-800 hover:bg-gray-100 rounded-lg text-xs font-semibold shadow-xs transition-colors">
                                <i class="fas fa-edit mr-1.5 text-gray-600"></i> Edit Profile
                            </a>
                            <a href="{{ route('admin.users.user_list', ['name' => 'Patient']) }}" class="inline-flex items-center px-3 py-2 bg-black/20 hover:bg-black/30 text-white rounded-lg text-xs font-semibold shadow-xs transition-colors">
                                <i class="fas fa-arrow-left mr-1.5"></i> Back
                            </a>
                        </div>
                    </div>
                </div>

                {{-- Bottom Info Bar: Guardian, Address, Registered Date --}}
                <div class="bg-gray-50 px-6 py-3 border-t border-gray-200 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4 text-xs text-gray-600">
                    <div>
                        <span class="text-gray-400 block uppercase font-medium text-[10px]">Guardian Name</span>
                        <span class="font-semibold text-gray-800">{{ $patient->guardian_name ?: '-' }}</span>
                    </div>
                    <div class="sm:col-span-2">
                        <span class="text-gray-400 block uppercase font-medium text-[10px]">Residential Address</span>
                        <span class="font-semibold text-gray-800 truncate block" title="{{ $patient->address }}">{{ $patient->address ?: '-' }}</span>
                    </div>
                    <div>
                        <span class="text-gray-400 block uppercase font-medium text-[10px]">Registered Since</span>
                        <span class="font-semibold text-gray-800">{{ $patient->created_at ? date('d M Y, h:i A', strtotime($patient->created_at)) : '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- KPI SUMMARY METRICS --}}
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
                {{-- IPD Admissions --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">IPD Admissions</span>
                        <div class="text-2xl font-black text-blue-600 mt-0.5">{{ $ipdAdmissions->count() }}</div>
                        <span class="text-[10px] text-gray-400">Total hospital stays</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center text-lg">
                        <i class="fas fa-procedures"></i>
                    </div>
                </div>

                {{-- OPD Visits --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">OPD Consultations</span>
                        <div class="text-2xl font-black text-teal-600 mt-0.5">{{ $opdVisits->count() }}</div>
                        <span class="text-[10px] text-gray-400">Doctor consultations</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center text-lg">
                        <i class="fas fa-stethoscope"></i>
                    </div>
                </div>

                {{-- Prescriptions --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">Prescriptions</span>
                        <div class="text-2xl font-black text-purple-600 mt-0.5">{{ $prescriptions->count() }}</div>
                        <span class="text-[10px] text-gray-400">Doctor Rx slips</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                        <i class="fas fa-file-prescription"></i>
                    </div>
                </div>

                {{-- Pathology Tests --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">Pathology Bills</span>
                        <div class="text-2xl font-black text-amber-600 mt-0.5">{{ count($pathologyBills) }}</div>
                        <span class="text-[10px] text-gray-400">Lab test records</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fas fa-vial"></i>
                    </div>
                </div>

                {{-- Pharmacy Bills --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">Pharmacy Bills</span>
                        <div class="text-2xl font-black text-indigo-600 mt-0.5">{{ count($medicineBills) }}</div>
                        <span class="text-[10px] text-gray-400">Dispensed invoices</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-lg">
                        <i class="fas fa-pills"></i>
                    </div>
                </div>

                {{-- Outstanding Due --}}
                <div class="bg-white rounded-xl p-4 border border-gray-200 shadow-2xs flex items-center justify-between">
                    <div>
                        <span class="text-[11px] font-semibold uppercase text-gray-500 tracking-wider">Balance Due</span>
                        <div class="text-2xl font-black {{ $totalDue > 0 ? 'text-red-600' : 'text-emerald-600' }} mt-0.5">
                            ₹{{ number_format($totalDue, 0) }}
                        </div>
                        <span class="text-[10px] text-gray-400">Paid: ₹{{ number_format($totalPaid, 0) }}</span>
                    </div>
                    <div class="w-10 h-10 rounded-lg {{ $totalDue > 0 ? 'bg-red-50 text-red-600' : 'bg-emerald-50 text-emerald-600' }} flex items-center justify-center text-lg">
                        <i class="fas fa-receipt"></i>
                    </div>
                </div>
            </div>

            {{-- TABBED MEDICAL RECORDS CONSOLE --}}
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
                
                {{-- Tabs Bar --}}
                <div class="border-b border-gray-200 bg-gray-50 px-4 flex space-x-1 sm:space-x-2 overflow-x-auto text-xs font-semibold text-gray-600 no-scrollbar">
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-indigo-600 text-indigo-600 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-timeline">
                        <i class="fas fa-stream"></i> Master Timeline ({{ count($timeline) }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-ipd">
                        <i class="fas fa-procedures text-blue-500"></i> IPD Admissions ({{ $ipdAdmissions->count() }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-opd">
                        <i class="fas fa-stethoscope text-teal-500"></i> OPD Visits ({{ $opdVisits->count() }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-prescriptions">
                        <i class="fas fa-file-prescription text-purple-500"></i> Prescriptions ({{ $prescriptions->count() }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-pathology">
                        <i class="fas fa-vial text-amber-500"></i> Pathology & Lab ({{ count($pathologyBills) }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-pharmacy">
                        <i class="fas fa-pills text-indigo-500"></i> Pharmacy ({{ count($medicineBills) }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-vitals">
                        <i class="fas fa-heartbeat text-rose-500"></i> Clinical Vitals ({{ $ipdVitals->count() + $opdVitals->count() }})
                    </button>
                    <button type="button" class="history-tab-btn py-3 px-3.5 border-b-2 border-transparent hover:text-gray-900 flex items-center gap-1.5 whitespace-nowrap" data-target="tab-billing">
                        <i class="fas fa-file-invoice-dollar text-emerald-500"></i> Financial Ledger
                    </button>
                </div>

                {{-- Tab Contents Area --}}
                <div class="p-6">

                    {{-- TAB 1: MASTER CHRONOLOGICAL TIMELINE --}}
                    <div id="tab-timeline" class="history-tab-content space-y-4">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-history text-indigo-600 mr-2"></i> Chronological Medical Timeline
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    Complete event-by-event history of all OPD visits, IPD admissions, prescriptions, tests, medications, and payments.
                                </p>
                            </div>
                            
                            {{-- Timeline Event Filter --}}
                            <div class="flex flex-wrap gap-1.5 text-xs">
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-indigo-600 text-white font-medium" data-filter="all">All ({{ count($timeline) }})</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="IPD_ADMISSION,IPD_DISCHARGE">IPD</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="OPD_VISIT">OPD</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="PRESCRIPTION">Prescriptions</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="PATHOLOGY">Pathology</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="PHARMACY">Pharmacy</button>
                                <button type="button" class="timeline-filter-btn px-2.5 py-1 rounded-full bg-gray-100 text-gray-700 hover:bg-gray-200 font-medium" data-filter="PAYMENT">Payments</button>
                            </div>
                        </div>

                        {{-- Timeline List --}}
                        <div class="relative pl-6 sm:pl-8 space-y-6 before:content-[''] before:absolute before:left-3 sm:before:left-4 before:top-2 before:bottom-2 before:w-0.5 before:bg-gray-200" id="timeline_events_container">
                            @forelse ($timeline as $item)
                                <div class="timeline-item relative group" data-type="{{ $item['type'] }}">
                                    {{-- Node Icon --}}
                                    <div class="absolute -left-6 sm:-left-8 top-1.5 w-6 h-6 sm:w-8 sm:h-8 rounded-full bg-white border-2 border-gray-300 group-hover:border-indigo-600 flex items-center justify-center text-xs shadow-xs transition-colors">
                                        <i class="{{ $item['icon'] }}"></i>
                                    </div>

                                    {{-- Event Card --}}
                                    <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-2xs hover:shadow-sm transition-shadow">
                                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-1.5 pb-2 border-b border-gray-100">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="px-2 py-0.5 rounded text-[11px] font-bold border {{ $item['badge_color'] }}">
                                                    {{ $item['badge'] }}
                                                </span>
                                                <span class="font-bold text-gray-900 text-sm">{{ $item['title'] }}</span>
                                            </div>
                                            <span class="text-xs text-gray-500 flex items-center font-mono">
                                                <i class="far fa-clock mr-1 text-gray-400"></i> {{ $item['date_str'] }}
                                            </span>
                                        </div>

                                        <p class="text-xs text-gray-600 mt-2">
                                            {{ $item['description'] }}
                                        </p>

                                        @if (!empty($item['link']))
                                            <div class="mt-3 pt-2 border-t border-gray-100 flex justify-end">
                                                <a href="{{ $item['link'] }}" class="inline-flex items-center text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                                    View Details <i class="fas fa-chevron-right ml-1 text-[10px]"></i>
                                                </a>
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-8 text-gray-400 text-sm">
                                    <i class="fas fa-info-circle text-2xl mb-2"></i>
                                    <p>No historical events found for this patient.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>

                    {{-- TAB 2: IPD ADMISSIONS --}}
                    <div id="tab-ipd" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-procedures text-blue-600 mr-2"></i> In-Patient Department (IPD) Admissions
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">List of all hospital admissions, bed allocations, stay durations and medical discharge records.</p>
                            </div>
                            <a href="{{ route('admin.ipd.add', ['patient_id' => $patient->id, 'uhid' => $displayUhid]) }}" class="px-3 py-1.5 bg-blue-600 hover:bg-blue-700 text-white rounded text-xs font-semibold">
                                <i class="fas fa-plus mr-1"></i> Admit to IPD
                            </a>
                        </div>

                        @if ($ipdAdmissions->isNotEmpty())
                            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">IPD No</th>
                                            <th class="px-4 py-3 text-left">Admission Date</th>
                                            <th class="px-4 py-3 text-left">Doctor</th>
                                            <th class="px-4 py-3 text-left">Bed / Ward</th>
                                            <th class="px-4 py-3 text-left">Charges / Paid</th>
                                            <th class="px-4 py-3 text-center">Status</th>
                                            <th class="px-4 py-3 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($ipdAdmissions as $ipd)
                                            @php
                                                $charges = $ipd->charges->sum('total') ?: 0;
                                                $paid = $ipd->payments->sum('amount') ?: 0;
                                                $isDischarged = !empty($ipd->discharge_date);
                                            @endphp
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 font-bold text-blue-600">
                                                    <a href="{{ route('admin.ipd.detail', $ipd->id) }}" class="hover:underline">
                                                        {{ $ipd->ipd_no }}
                                                    </a>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    {{ $ipd->admission_date ? date('d-M-Y, h:i A', strtotime($ipd->admission_date)) : '-' }}
                                                    @if ($isDischarged)
                                                        <div class="text-[10px] text-gray-400">Discharged: {{ date('d-M-Y', strtotime($ipd->discharge_date)) }}</div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 font-medium text-gray-900 max-w-xs truncate" title="{{ $ipd->doctor->name ?? 'N/A' }}">
                                                    {{ $ipd->doctor->name ?? 'N/A' }}
                                                </td>
                                                <td class="px-4 py-3 text-gray-600">
                                                    {{ $ipd->beds ? $ipd->beds->name : 'N/A' }}
                                                    <span class="text-[10px] text-gray-400 block">{{ $ipd->beds->bedType->title ?? '' }}</span>
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="font-bold text-gray-900">₹{{ number_format($charges, 2) }}</span>
                                                    <div class="text-[10px] text-emerald-600 font-medium">Paid: ₹{{ number_format($paid, 2) }}</div>
                                                </td>
                                                <td class="px-4 py-3 text-center">
                                                    @if ($isDischarged)
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-gray-100 text-gray-700 border border-gray-200">Discharged</span>
                                                    @else
                                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-green-100 text-green-800 border border-green-200">Active (Admitted)</span>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <a href="{{ route('admin.ipd.detail', $ipd->id) }}" class="px-2.5 py-1 bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded font-semibold text-xs transition-colors">
                                                        View IPD File
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-procedures text-3xl mb-2 text-gray-300"></i>
                                <p>No IPD admission records found for this patient.</p>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 3: OPD VISITS --}}
                    <div id="tab-opd" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-stethoscope text-teal-600 mr-2"></i> Out-Patient Department (OPD) Consultations
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Summary of all OPD clinic visits, symptoms recorded and consulting doctors.</p>
                            </div>
                            <a href="{{ route('admin.opd.add') }}" class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white rounded text-xs font-semibold">
                                <i class="fas fa-plus mr-1"></i> New OPD Visit
                            </a>
                        </div>

                        @if ($opdVisits->isNotEmpty())
                            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">OPD No</th>
                                            <th class="px-4 py-3 text-left">Appointment Date</th>
                                            <th class="px-4 py-3 text-left">Consulting Doctor</th>
                                            <th class="px-4 py-3 text-left">Symptoms & Notes</th>
                                            <th class="px-4 py-3 text-left">Fee / Mode</th>
                                            <th class="px-4 py-3 text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($opdVisits as $opd)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 font-bold text-teal-600">
                                                    <a href="{{ route('admin.opd.detail', $opd->id) }}" class="hover:underline">
                                                        {{ $opd->opd_no }}
                                                    </a>
                                                </td>
                                                <td class="px-4 py-3 text-gray-700">
                                                    {{ $opd->appointment_date ? date('d-M-Y, h:i A', strtotime($opd->appointment_date)) : '-' }}
                                                </td>
                                                <td class="px-4 py-3 font-medium text-gray-900 max-w-xs truncate" title="{{ $opd->doctor->name ?? 'N/A' }}">
                                                    {{ $opd->doctor->name ?? 'N/A' }}
                                                </td>
                                                <td class="px-4 py-3 text-gray-600 max-w-xs truncate" title="{{ $opd->symptoms }}">
                                                    {{ $opd->symptoms ?: '-' }}
                                                </td>
                                                <td class="px-4 py-3">
                                                    <span class="font-bold text-gray-900">₹{{ number_format($opd->standard_charge ?: 0, 2) }}</span>
                                                    <span class="text-[10px] text-gray-400 block">{{ $opd->payment_mode ?: 'Cash' }}</span>
                                                </td>
                                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                                    <a href="{{ route('admin.opd.detail', $opd->id) }}" class="px-2.5 py-1 bg-teal-50 text-teal-700 hover:bg-teal-100 rounded font-semibold text-xs transition-colors">
                                                        View OPD Slip
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-stethoscope text-3xl mb-2 text-gray-300"></i>
                                <p>No OPD visits recorded for this patient.</p>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 4: PRESCRIPTIONS & MEDICATIONS --}}
                    <div id="tab-prescriptions" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-file-prescription text-purple-600 mr-2"></i> Prescriptions & Prescribed Medications
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Comprehensive list of all prescriptions, drugs, dosages, routes, and doctor advice.</p>
                            </div>
                        </div>

                        @forelse ($prescriptions as $rx)
                            <div class="border border-gray-200 rounded-lg overflow-hidden bg-white shadow-2xs">
                                <div class="bg-purple-50/60 px-4 py-3 border-b border-purple-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                                    <div class="flex items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-purple-200 text-purple-900 font-mono">
                                            Rx #{{ $rx->id }}
                                        </span>
                                        <span class="text-xs font-bold text-gray-900">
                                            Prescribed by: {{ $rx->doctor->name ?? 'Doctor' }}
                                        </span>
                                    </div>
                                    <span class="text-xs text-gray-500">
                                        <i class="far fa-calendar-alt mr-1 text-gray-400"></i> {{ $rx->created_at ? date('d M Y, h:i A', strtotime($rx->created_at)) : '-' }}
                                    </span>
                                </div>

                                @if (!empty($rx->headernotes))
                                    <div class="px-4 py-2 bg-gray-50 text-xs text-gray-600 italic border-b border-gray-100">
                                        <strong>Clinical Notes:</strong> {{ $rx->headernotes }}
                                    </div>
                                @endif

                                <div class="p-4">
                                    @if ($rx->medicines && $rx->medicines->isNotEmpty())
                                        <div class="overflow-x-auto">
                                            <table class="min-w-full divide-y divide-gray-100 text-xs">
                                                <thead class="text-gray-500 uppercase font-semibold text-[10px] bg-gray-50">
                                                    <tr>
                                                        <th class="px-3 py-2 text-left">Medicine Name</th>
                                                        <th class="px-3 py-2 text-left">Dosage</th>
                                                        <th class="px-3 py-2 text-left">Route</th>
                                                        <th class="px-3 py-2 text-left">Frequency</th>
                                                        <th class="px-3 py-2 text-left">Duration</th>
                                                        <th class="px-3 py-2 text-left">Instructions</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-gray-100">
                                                    @foreach ($rx->medicines as $m)
                                                        <tr class="hover:bg-gray-50">
                                                            <td class="px-3 py-2 font-bold text-gray-900">
                                                                {{ $m->medicine_name ?: ($m->medicine->name ?? 'Medicine') }}
                                                            </td>
                                                            <td class="px-3 py-2 text-gray-600">{{ $m->dosage ?: '-' }}</td>
                                                            <td class="px-3 py-2 text-gray-600">{{ $m->route ?: '-' }}</td>
                                                            <td class="px-3 py-2 text-gray-600">{{ $m->doseInterval ?: ($m->time ?: '-') }}</td>
                                                            <td class="px-3 py-2 text-gray-600">{{ $m->duration ?: '-' }}</td>
                                                            <td class="px-3 py-2 text-gray-500 italic">{{ $m->instructions ?: '-' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @else
                                        <p class="text-xs text-gray-400 italic">No individual medicine items specified on this prescription slip.</p>
                                    @endif
                                </div>

                                @if (!empty($rx->footernotes))
                                    <div class="px-4 py-2 bg-gray-50 text-xs text-gray-600 border-t border-gray-100">
                                        <strong>Footer Advice:</strong> {{ $rx->footernotes }}
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-file-prescription text-3xl mb-2 text-gray-300"></i>
                                <p>No prescriptions recorded for this patient.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- TAB 5: PATHOLOGY & LAB TESTS --}}
                    <div id="tab-pathology" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-vial text-amber-600 mr-2"></i> Pathology & Laboratory Investigations
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Laboratory diagnostic test orders, bill amounts, and investigation reports.</p>
                            </div>
                        </div>

                        @if (!empty($pathologyBills))
                            <div class="space-y-4">
                                @foreach ($pathologyBills as $pb)
                                    @php $bill = $pb['bill']; @endphp
                                    <div class="border border-gray-200 rounded-lg overflow-hidden bg-white shadow-2xs">
                                        <div class="bg-amber-50/60 px-4 py-3 border-b border-amber-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-amber-200 text-amber-900 font-mono">
                                                    Bill #{{ $bill->bill_no }}
                                                </span>
                                                <span class="text-xs font-bold text-gray-900">Total: ₹{{ number_format($bill->amount, 2) }}</span>
                                                <span class="text-xs text-emerald-600 font-semibold">(Paid: ₹{{ number_format($bill->paid_amount, 2) }})</span>
                                            </div>
                                            <span class="text-xs text-gray-500">
                                                <i class="far fa-calendar-alt mr-1 text-gray-400"></i> {{ date('d M Y, h:i A', strtotime($bill->created_at)) }}
                                            </span>
                                        </div>

                                        <div class="p-4">
                                            @if (!empty($pb['tests']) && count($pb['tests']) > 0)
                                                <ul class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2 text-xs">
                                                    @foreach ($pb['tests'] as $t)
                                                        <li class="p-2.5 rounded bg-gray-50 border border-gray-100 flex justify-between items-center">
                                                            <span class="font-semibold text-gray-800">{{ $t->test_name ?: 'Pathology Test' }}</span>
                                                            <span class="font-mono text-gray-500">₹{{ number_format($t->amount, 2) }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            @else
                                                <p class="text-xs text-gray-400 italic">No specific tests listed in this bill.</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-vial text-3xl mb-2 text-gray-300"></i>
                                <p>No pathology or laboratory test records found for this patient.</p>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 6: PHARMACY BILLS --}}
                    <div id="tab-pharmacy" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-pills text-indigo-600 mr-2"></i> Pharmacy & Dispensed Medicines
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Medicine purchases, lot numbers, quantities dispensed, and pharmacy bills.</p>
                            </div>
                        </div>

                        @if (!empty($medicineBills))
                            <div class="space-y-4">
                                @foreach ($medicineBills as $mb)
                                    @php $bill = $mb['bill']; @endphp
                                    <div class="border border-gray-200 rounded-lg overflow-hidden bg-white shadow-2xs">
                                        <div class="bg-indigo-50/60 px-4 py-3 border-b border-indigo-100 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2">
                                            <div class="flex items-center gap-2">
                                                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-indigo-200 text-indigo-900 font-mono">
                                                    Bill #{{ $bill->bill_number }}
                                                </span>
                                                <span class="text-xs font-bold text-gray-900">Total: ₹{{ number_format($bill->net_amount, 2) }}</span>
                                            </div>
                                            <span class="text-xs text-gray-500">
                                                <i class="far fa-calendar-alt mr-1 text-gray-400"></i> {{ date('d M Y, h:i A', strtotime($bill->created_at)) }}
                                            </span>
                                        </div>

                                        <div class="p-4">
                                            @if (!empty($mb['items']) && count($mb['items']) > 0)
                                                <table class="min-w-full divide-y divide-gray-100 text-xs">
                                                    <thead class="text-gray-500 uppercase font-semibold text-[10px] bg-gray-50">
                                                        <tr>
                                                            <th class="px-3 py-2 text-left">Medicine</th>
                                                            <th class="px-3 py-2 text-left">Lot / Batch</th>
                                                            <th class="px-3 py-2 text-right">Price</th>
                                                            <th class="px-3 py-2 text-right">Qty</th>
                                                            <th class="px-3 py-2 text-right">Total</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody class="divide-y divide-gray-100">
                                                        @foreach ($mb['items'] as $item)
                                                            <tr class="hover:bg-gray-50">
                                                                <td class="px-3 py-2 font-bold text-gray-900">{{ $item->medicine_name ?: 'Medicine' }}</td>
                                                                <td class="px-3 py-2 text-gray-500">{{ $item->lot_no ?: '-' }}</td>
                                                                <td class="px-3 py-2 text-right text-gray-700">₹{{ number_format($item->price, 2) }}</td>
                                                                <td class="px-3 py-2 text-right font-semibold text-gray-900">{{ $item->quantity }}</td>
                                                                <td class="px-3 py-2 text-right font-bold text-indigo-600">₹{{ number_format($item->amount, 2) }}</td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            @else
                                                <p class="text-xs text-gray-400 italic">No individual items available for this bill.</p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-pills text-3xl mb-2 text-gray-300"></i>
                                <p>No pharmacy medicine bills found for this patient.</p>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 7: CLINICAL VITALS --}}
                    <div id="tab-vitals" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-heartbeat text-rose-600 mr-2"></i> Clinical Vitals History
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Recorded Blood Pressure, Pulse, Temperature, SpO2, and Blood Sugar across visits.</p>
                            </div>
                        </div>

                        @php
                            $allVitals = $ipdVitals->concat($opdVitals)->sortByDesc('recorded_at');
                        @endphp

                        @if ($allVitals->isNotEmpty())
                            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Date & Time</th>
                                            <th class="px-4 py-3 text-left">Shift / Context</th>
                                            <th class="px-4 py-3 text-center">BP (mmHg)</th>
                                            <th class="px-4 py-3 text-center">Pulse (bpm)</th>
                                            <th class="px-4 py-3 text-center">Temp (°F)</th>
                                            <th class="px-4 py-3 text-center">SpO2 (%)</th>
                                            <th class="px-4 py-3 text-center">RBS (mg/dL)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($allVitals as $v)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 font-semibold text-gray-900">
                                                    {{ $v->recorded_at ? date('d-M-Y, h:i A', strtotime($v->recorded_at)) : '-' }}
                                                </td>
                                                <td class="px-4 py-3 text-gray-600">
                                                    <span class="px-2 py-0.5 rounded text-[10px] bg-gray-100 text-gray-700 font-medium">
                                                        {{ $v->shift ?: 'Regular' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 text-center font-mono font-bold {{ !empty($v->blood_pressure) ? 'text-red-700' : 'text-gray-400' }}">
                                                    {{ $v->blood_pressure ?: '-' }}
                                                </td>
                                                <td class="px-4 py-3 text-center font-mono font-bold text-gray-800">
                                                    {{ $v->pulse ?: '-' }}
                                                </td>
                                                <td class="px-4 py-3 text-center font-mono font-bold text-gray-800">
                                                    {{ $v->temperature ?: '-' }}
                                                </td>
                                                <td class="px-4 py-3 text-center font-mono font-bold {{ ($v->spo2 && (int)$v->spo2 < 95) ? 'text-red-600 font-black' : 'text-emerald-700' }}">
                                                    {{ $v->spo2 ? $v->spo2 . '%' : '-' }}
                                                </td>
                                                <td class="px-4 py-3 text-center font-mono text-gray-800">
                                                    {{ $v->rbs ?: '-' }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-10 bg-gray-50 rounded-lg text-gray-400 text-sm">
                                <i class="fas fa-heartbeat text-3xl mb-2 text-gray-300"></i>
                                <p>No vitals recordings found for this patient.</p>
                            </div>
                        @endif
                    </div>

                    {{-- TAB 8: BILLING & FINANCIAL LEDGER --}}
                    <div id="tab-billing" class="history-tab-content hidden space-y-4">
                        <div class="flex justify-between items-center pb-3 border-b border-gray-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900 flex items-center">
                                    <i class="fas fa-file-invoice-dollar text-emerald-600 mr-2"></i> Financial Ledger & Payment History
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">Comprehensive audit trail of all payments collected, charges billed, and current account status.</p>
                            </div>
                        </div>

                        {{-- Financial Breakdown Banner --}}
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 rounded-xl bg-gray-50 border border-gray-200">
                            <div class="p-3 bg-white rounded-lg border border-gray-200">
                                <span class="text-xs text-gray-500 uppercase font-bold">Total Amount Billed</span>
                                <div class="text-xl font-black text-gray-900 mt-1">₹{{ number_format($totalBilled, 2) }}</div>
                            </div>
                            <div class="p-3 bg-white rounded-lg border border-gray-200">
                                <span class="text-xs text-emerald-600 uppercase font-bold">Total Amount Paid</span>
                                <div class="text-xl font-black text-emerald-600 mt-1">₹{{ number_format($totalPaid, 2) }}</div>
                            </div>
                            <div class="p-3 bg-white rounded-lg border {{ $totalDue > 0 ? 'border-red-200 bg-red-50/30' : 'border-gray-200' }}">
                                <span class="text-xs {{ $totalDue > 0 ? 'text-red-700' : 'text-gray-500' }} uppercase font-bold">Current Net Due</span>
                                <div class="text-xl font-black {{ $totalDue > 0 ? 'text-red-700' : 'text-emerald-700' }} mt-1">₹{{ number_format($totalDue, 2) }}</div>
                            </div>
                        </div>

                        {{-- Payment Collections Table --}}
                        <h4 class="font-bold text-gray-800 text-sm mt-4">Recorded Payment Receipts</h4>
                        @if ($paymentCollections->isNotEmpty())
                            <div class="overflow-x-auto border border-gray-200 rounded-lg">
                                <table class="min-w-full divide-y divide-gray-200 text-xs">
                                    <thead class="bg-gray-50 text-gray-500 uppercase font-semibold">
                                        <tr>
                                            <th class="px-4 py-3 text-left">Receipt ID</th>
                                            <th class="px-4 py-3 text-left">Date</th>
                                            <th class="px-4 py-3 text-left">Department</th>
                                            <th class="px-4 py-3 text-left">Payment Mode</th>
                                            <th class="px-4 py-3 text-left">Payment Type</th>
                                            <th class="px-4 py-3 text-right">Amount Paid</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 bg-white">
                                        @foreach ($paymentCollections as $col)
                                            <tr class="hover:bg-gray-50">
                                                <td class="px-4 py-3 font-mono font-bold text-gray-900">#{{ $col->id }}</td>
                                                <td class="px-4 py-3 text-gray-700">{{ date('d-M-Y, h:i A', strtotime($col->created_at)) }}</td>
                                                <td class="px-4 py-3">
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-800">
                                                        {{ $col->department_type ?: 'General' }}
                                                    </span>
                                                </td>
                                                <td class="px-4 py-3 font-medium text-gray-800">{{ $col->payment_method ?: 'Cash' }}</td>
                                                <td class="px-4 py-3 text-gray-600">{{ $col->Payment_type ?: 'Deposit' }}</td>
                                                <td class="px-4 py-3 text-right font-black text-emerald-600">₹{{ number_format($col->amount, 2) }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-6 bg-gray-50 rounded-lg text-gray-400 text-xs italic">
                                No direct payment collection logs recorded for this patient.
                            </div>
                        @endif
                    </div>

                </div>
            </div>

        </div>
    </div>
</body>
@endsection

@push('js')
<script>
    function copyUhid(text) {
        if (!navigator.clipboard) {
            let textArea = document.createElement("textarea");
            textArea.value = text;
            document.body.appendChild(textArea);
            textArea.select();
            document.execCommand("copy");
            document.body.removeChild(textArea);
            alert("UHID copied: " + text);
            return;
        }
        navigator.clipboard.writeText(text).then(function() {
            alert("UHID copied: " + text);
        });
    }

    $(document).ready(function() {
        // Tab switching
        $('.history-tab-btn').on('click', function() {
            let targetId = $(this).data('target');

            // Tab styling
            $('.history-tab-btn').removeClass('border-indigo-600 text-indigo-600').addClass('border-transparent text-gray-600');
            $(this).removeClass('border-transparent text-gray-600').addClass('border-indigo-600 text-indigo-600');

            // Show content
            $('.history-tab-content').addClass('hidden');
            $('#' + targetId).removeClass('hidden');
        });

        // Timeline type filters
        $('.timeline-filter-btn').on('click', function() {
            let filter = $(this).data('filter');

            // Button styling
            $('.timeline-filter-btn').removeClass('bg-indigo-600 text-white').addClass('bg-gray-100 text-gray-700');
            $(this).removeClass('bg-gray-100 text-gray-700').addClass('bg-indigo-600 text-white');

            if (filter === 'all') {
                $('.timeline-item').show();
            } else {
                let allowedTypes = filter.split(',');
                $('.timeline-item').each(function() {
                    let itemType = $(this).data('type');
                    if (allowedTypes.indexOf(itemType) !== -1) {
                        $(this).show();
                    } else {
                        $(this).hide();
                    }
                });
            }
        });
    });
</script>
@endpush
