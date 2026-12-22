@extends('layouts.dashboard')

@section('title', $title)

@section('content')
    <div class="max-w-5xl mx-auto space-y-6">
        <div class="bg-white border border-[#CBD5E1] rounded-2xl p-6 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">
                    {{ $kodeUi }}
                </span>
                <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                    Akses Terverifikasi ({{ ucfirst(auth()->user()->role) }})
                </span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $title }}</h1>
            <p class="text-sm text-slate-600 mt-1">{{ $subtitle }}</p>
        </div>
    </div>
@endsection
