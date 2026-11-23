@extends('layouts.admin')

@section('content')
<body class="bg-gray-50 min-h-screen">
    <div class="container mx-auto px-4 py-8">
        <div class="bg-white rounded-xl shadow-md overflow-hidden">
            {{-- Flash Messages --}}
            @if (session('success'))
                <div class="mb-4 mx-6 mt-6 px-4 py-3 rounded-lg bg-green-50 text-green-800 border border-green-200 flex items-center shadow-sm">
                    <svg class="w-5 h-5 mr-2 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="mb-4 mx-6 mt-6 px-4 py-3 rounded-lg bg-red-50 text-red-800 border border-red-200 flex items-center shadow-sm">
                    <svg class="w-5 h-5 mr-2 text-red-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                    </svg>
                    {{ session('error') }}
                </div>
            @endif

            {{-- Header Section --}}
            <div class="px-6 py-4 border-b border-gray-200 bg-white">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-800">{{ $name }} Management</h2>
                        <p class="text-sm text-gray-600 mt-1">Manage and view all {{ strtolower($name) }} records in the system</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        @if ($name === 'Patient')
                            <a href="{{ route('admin.users.merge_view') }}" class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-md shadow-sm text-sm font-medium text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-amber-500 transition-colors">
                                <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                                </svg>
                                Merge Patients
                            </a>
                        @endif
                        <a href="{{ route('admin.users.add', $name) }}" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-600 to-purple-700 border border-transparent rounded-md shadow-sm text-sm font-medium text-white hover:from-purple-700 hover:to-purple-800 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 shadow-sm transition-colors">
                            <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            New {{ $name }} 
                        </a>
                        <a href="{{ url()->previous() }}" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition-colors">
                            <svg class="-ml-1 mr-2 h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                            </svg>
                            Back
                        </a>
                    </div>
                </div>
            </div>

            {{-- Search & Filter Section --}}
            <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
                <form method="GET" action="{{ route('admin.users.user_list', $name) }}" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 items-end">
                    {{-- Search Input --}}
                    <div class="lg:col-span-2">
                        <label class="block text-xs font-semibold text-gray-700 mb-1">
                            Search {{ $name === 'Patient' ? '(Name, Phone, UHID, Address)' : '(Name, Email, Phone)' }}
                        </label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </div>
                            <input type="text" name="search" value="{{ $search ?? '' }}"
                                placeholder="{{ $name === 'Patient' ? 'Search by Name, Phone, or UHID...' : 'Search by Name, Email, or Phone...' }}"
                                class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white">
                        </div>
                    </div>

                    {{-- Gender Filter --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">Gender</label>
                        <select name="gender" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white">
                            <option value="">All Genders</option>
                            <option value="Male" {{ ($gender ?? '') === 'Male' ? 'selected' : '' }}>Male</option>
                            <option value="Female" {{ ($gender ?? '') === 'Female' ? 'selected' : '' }}>Female</option>
                            <option value="Other" {{ ($gender ?? '') === 'Other' ? 'selected' : '' }}>Other</option>
                        </select>
                    </div>

                    {{-- From Date --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $from_date ?? '' }}"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white">
                    </div>

                    {{-- To Date --}}
                    <div>
                        <label class="block text-xs font-semibold text-gray-700 mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $to_date ?? '' }}"
                            class="w-full px-3 py-2 text-sm border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-purple-500 bg-white">
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex space-x-2">
                        <button type="submit"
                            class="flex-1 inline-flex justify-center items-center px-4 py-2 bg-purple-600 text-white text-sm font-medium rounded-md hover:bg-purple-700 transition-colors shadow-sm">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                            </svg>
                            Filter
                        </button>
                        <a href="{{ route('admin.users.user_list', $name) }}"
                            class="inline-flex justify-center items-center px-3 py-2 bg-gray-200 text-gray-700 text-sm font-medium rounded-md hover:bg-gray-300 transition-colors"
                            title="Reset all filters">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                        </a>
                    </div>
                </form>

                {{-- Filter Active Status Indicator --}}
                @if (!empty($search) || !empty($gender) || !empty($from_date) || !empty($to_date))
                    <div class="mt-3 flex items-center text-xs text-purple-700 font-medium">
                        <span class="mr-2">Active Filters:</span>
                        @if (!empty($search))
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">
                                Query: "{{ $search }}"
                            </span>
                        @endif
                        @if (!empty($gender))
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">
                                Gender: {{ $gender }}
                            </span>
                        @endif
                        @if (!empty($from_date) || !empty($to_date))
                            <span class="inline-flex items-center px-2 py-0.5 rounded bg-purple-100 text-purple-800 mr-1.5">
                                Date: {{ $from_date ?: 'Start' }} to {{ $to_date ?: 'Now' }}
                            </span>
                        @endif
                        <a href="{{ route('admin.users.user_list', $name) }}" class="text-red-600 hover:text-red-800 underline ml-2">Clear all</a>
                    </div>
                @endif
            </div>

            {{-- User Table --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider w-12">#</th>
                            @if ($name === 'Patient')
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Patient Name & UHID</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Phone Number</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Gender / Age</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Address</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Registered</th>
                            @else
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Full Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Email</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-gray-500 uppercase tracking-wider">Phone</th>
                            @endif
                            <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @forelse($users as $index => $user)
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-500">
                                    {{ $users->firstItem() + $index }}
                                </td>

                                @if ($name === 'Patient')
                                    {{-- Patient Name & UHID --}}
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <img class="h-10 w-10 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random" alt="{{ $user->name }}">
                                            </div>
                                            <div class="ml-3">
                                                <a href="{{ route('admin.users.patient_history', $user->id) }}" class="text-sm font-bold text-gray-900 hover:text-indigo-600 hover:underline" title="View Patient Medical History">
                                                    {{ $user->name }}
                                                </a>
                                                <div class="flex items-center gap-1.5 mt-0.5">
                                                    @php $displayUhid = $user->uhid ?: ($user->patientProfile?->patient_unique_id ?? null); @endphp
                                                    @if (!empty($displayUhid))
                                                        <a href="{{ route('admin.users.patient_history', $user->id) }}" class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-purple-100 text-purple-800 border border-purple-200 hover:bg-purple-200" title="View Patient Medical History">
                                                            {{ $displayUhid }}
                                                        </a>
                                                    @else
                                                        <span class="text-xs text-gray-400 italic">No UHID</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </td>

                                    {{-- Phone Number --}}
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-800">
                                        @if (!empty($user->phone))
                                            <div class="flex items-center font-medium">
                                                <i class="fas fa-phone-alt text-gray-400 text-xs mr-1.5"></i>
                                                {{ $user->phone }}
                                            </div>
                                        @else
                                            <span class="text-gray-400 text-xs italic">N/A</span>
                                        @endif
                                    </td>

                                    {{-- Gender & Age --}}
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        <div>{{ $user->gender ?: 'N/A' }}</div>
                                        <div class="text-xs text-gray-500">
                                            @if (!empty($user->age))
                                                {{ $user->age }} yrs
                                            @elseif (!empty($user->dob))
                                                {{ \Carbon\Carbon::parse($user->dob)->age }} yrs
                                            @endif
                                        </div>
                                    </td>

                                    {{-- Address --}}
                                    <td class="px-6 py-4 text-sm text-gray-600 max-w-xs truncate" title="{{ $user->address }}">
                                        {{ $user->address ?: '-' }}
                                    </td>

                                    {{-- Registered Date --}}
                                    <td class="px-6 py-4 whitespace-nowrap text-xs text-gray-500">
                                        {{ $user->created_at ? $user->created_at->format('d-M-Y') : '-' }}
                                    </td>

                                @else
                                    {{-- Other Users --}}
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-10 w-10">
                                                <img class="h-10 w-10 rounded-full" src="https://ui-avatars.com/api/?name={{ urlencode($user->name) }}&background=random" alt="{{ $user->name }}">
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900">{{ $user->name }}</div>
                                                <div class="text-sm text-gray-500">{{ $name }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <a href="mailto:{{ $user->email }}" class="text-purple-600 hover:text-purple-900">{{ $user->email ?: '-' }}</a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">
                                        {{ $user->phone ?: '-' }}
                                    </td>
                                @endif

                                {{-- Actions --}}
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <div class="flex justify-end space-x-1 sm:space-x-2">
                                        @if ($name === 'Patient')
                                            <a href="{{ route('admin.users.patient_history', $user->id) }}" class="text-blue-600 hover:text-blue-900 p-2 rounded-md hover:bg-blue-50 transition-colors" title="View Complete Medical History (IPD, OPD, Pathology, Medicines, Vitals)">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.users.edit', ['name' => $name, 'id' => $user->id]) }}" class="text-purple-600 hover:text-purple-900 p-2 rounded-md hover:bg-purple-50" title="Edit">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                            </svg>
                                        </a>
                                        <form action="{{ route('admin.users.delete', $user->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this user?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-900 p-2 rounded-md hover:bg-red-50" title="Delete">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $name === 'Patient' ? '7' : '5' }}" class="px-6 py-8 text-center text-sm text-gray-500">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-10 h-10 text-gray-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <span>No {{ strtolower($name) }} records found matching your search criteria.</span>
                                        @if (!empty($search) || !empty($gender) || !empty($from_date) || !empty($to_date))
                                            <a href="{{ route('admin.users.user_list', $name) }}" class="mt-2 text-xs font-semibold text-purple-600 hover:text-purple-800 underline">Reset all filters</a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="px-6 py-4 bg-white border-t border-gray-200">
                @include('partials.pagination')
            </div>
        </div>
    </div>
</body>
@endsection
