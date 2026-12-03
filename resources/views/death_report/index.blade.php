@extends('layouts.admin')
@section('title', 'Death Certificates')

@section('content')
<div class="p-6 bg-gray-50 min-h-screen font-sans">
    
    {{-- Flash Messages --}}
    @if (session('success'))
        <div class="mb-6 px-4 py-3 rounded-lg bg-green-50 text-green-800 border border-green-200 flex items-center shadow-sm text-sm">
            <i class="ph ph-check-circle text-green-600 text-lg mr-2 flex-shrink-0"></i>
            {{ session('success') }}
        </div>
    @endif
    @if (session('error'))
        <div class="mb-6 px-4 py-3 rounded-lg bg-red-50 text-red-800 border border-red-200 flex items-center shadow-sm text-sm">
            <i class="ph ph-warning-circle text-red-600 text-lg mr-2 flex-shrink-0"></i>
            {{ session('error') }}
        </div>
    @endif

    <div class="flex flex-col md:flex-row justify-between items-center mb-6 gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-800">Death Certificates</h1>
            <p class="text-sm text-gray-500">Manage and print death records.</p>
        </div>
        <a href="{{ route('admin.death_report.create') }}" 
           class="inline-flex items-center px-5 py-2.5 bg-red-600 text-white font-medium text-sm rounded-lg hover:bg-red-700 shadow-md transition-all active:scale-95">
            <i class="ph ph-plus-circle text-lg mr-2"></i> New Certificate
        </a>
    </div>

    <div class="bg-white p-4 rounded-xl shadow-sm border border-gray-200 mb-6">
        <form method="GET" action="{{ route('admin.death_report.index') }}" class="flex gap-2">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Search by Name or Reg No..." class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:ring-2 focus:ring-red-500 focus:border-red-500">
            <button type="submit" class="bg-gray-800 text-white px-5 py-2 rounded-lg hover:bg-gray-900 text-sm font-medium transition-colors">Search</button>
            @if(request('search'))
                <a href="{{ route('admin.death_report.index') }}" class="px-3 py-2 bg-gray-100 text-gray-600 hover:bg-gray-200 rounded-lg border border-gray-300 flex items-center" title="Reset">
                    <i class="ph ph-arrow-counter-clockwise text-lg"></i>
                </a>
            @endif
        </form>
    </div>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-gray-50 border-b">
                <tr>
                    <th class="p-4 font-bold text-gray-600 text-xs uppercase">Reg No</th>
                    <th class="p-4 font-bold text-gray-600 text-xs uppercase">Patient Name</th>
                    <th class="p-4 font-bold text-gray-600 text-xs uppercase">Date of Death</th>
                    <th class="p-4 font-bold text-gray-600 text-xs uppercase">Cause</th>
                    <th class="p-4 font-bold text-gray-600 text-xs uppercase text-center">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($reports as $rpt)
                <tr class="hover:bg-red-50/40 transition-colors">
                    <td class="p-4 font-bold text-red-600 font-mono">{{ $rpt->reg_no }}</td>
                    <td class="p-4 font-semibold text-gray-900">{{ $rpt->patient_name }}</td>
                    <td class="p-4 text-sm text-gray-700">
                        {{ date('d M, Y', strtotime($rpt->death_date)) }}
                        @if($rpt->death_time)
                            <span class="text-xs text-gray-400 block">{{ date('h:i A', strtotime($rpt->death_time)) }}</span>
                        @endif
                    </td>
                    <td class="p-4 text-sm text-gray-600">{{ $rpt->cause_of_death }}</td>
                    <td class="p-4 text-center whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="{{ route('admin.death_report.print', $rpt->id) }}" target="_blank" 
                               class="inline-flex items-center px-2.5 py-1.5 bg-white border border-gray-300 text-gray-700 text-xs font-semibold rounded-lg hover:bg-gray-50 hover:text-blue-600 transition-colors shadow-2xs" title="Print Certificate">
                                <i class="ph ph-printer text-base mr-1"></i> Print
                            </a>
                            <a href="{{ route('admin.death_report.edit', $rpt->id) }}" 
                               class="inline-flex items-center px-2.5 py-1.5 bg-amber-50 border border-amber-200 text-amber-700 text-xs font-semibold rounded-lg hover:bg-amber-100 hover:text-amber-800 transition-colors shadow-2xs" title="Edit / Correct Certificate">
                                <i class="ph ph-pencil-simple text-base mr-1"></i> Edit
                            </a>
                            <form action="{{ route('admin.death_report.destroy', $rpt->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this death certificate?')" class="inline-block">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex items-center px-2 py-1.5 bg-red-50 border border-red-200 text-red-600 text-xs font-semibold rounded-lg hover:bg-red-100 hover:text-red-700 transition-colors shadow-2xs" title="Delete Certificate">
                                    <i class="ph ph-trash text-base"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="p-8 text-center text-gray-400 text-sm">
                        <i class="ph ph-files text-3xl mb-2 block"></i>
                        No death certificates found.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
        @if($reports->hasPages())
            <div class="p-4 border-t bg-gray-50">{{ $reports->appends(request()->query())->links() }}</div>
        @endif
    </div>
</div>
@endsection