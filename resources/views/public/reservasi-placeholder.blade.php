@extends('layouts.public')

@section('title', 'Buat Reservasi — Rental PS Mpok')

@section('content')
    <div class="max-w-2xl mx-auto px-4 py-12">
        <div class="bg-white border border-[#CBD5E1] rounded-2xl p-6 sm:p-8 shadow-xs space-y-4">
            <span class="inline-block px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#2563EB] border border-blue-200">
                UI-02 &bull; Reservasi Unit
            </span>
            <h1 class="text-2xl font-bold text-[#0F172A]">Formulir Reservasi Unit</h1>
            <p class="text-sm text-slate-600">
                Halaman formulir reservasi &amp; pembayaran QRIS/Cash (Tahap 4) akan diimplementasikan di sini.
            </p>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#2563EB] hover:underline">
                &larr; Kembali ke Ketersediaan Unit
            </a>
        </div>
    </div>
@endsection
