@extends('layouts.admin')

@section('title', 'Detail Pengajuan | ' . $application->name)
@section('page_title', 'Join Us')

@section('content')
    @php
        $canManageJoinUs = Auth::user()->canManage('join_us');
    @endphp

    <div class="mx-auto max-w-3xl">
        <div class="mb-4 flex items-center justify-between gap-4">
            <a href="{{ route('admin.join-us.applications', $application->type) }}" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0A2373] hover:underline">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                <span>Kembali ke daftar {{ strtolower($application->type_label) }}</span>
            </a>

            @if ($canManageJoinUs)
                <form action="{{ route('admin.join-us.applications.destroy', $application->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengajuan dari &quot;{{ addslashes($application->name) }}&quot;?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-600 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600 transition cursor-pointer">
                        <i class="fa-regular fa-trash-can"></i>
                        <span>Hapus</span>
                    </button>
                </form>
            @endif
        </div>

        <div class="rounded-2xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-xs">
            <div class="border-b border-slate-200/80 pb-5">
                <div class="mb-3">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-medium bg-[#E8EEF8] text-[#0A2373]">
                        {{ $application->type_label }}
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
                    <div class="space-y-1">
                        <h1 class="text-lg sm:text-xl font-bold text-slate-900">
                            {{ $application->name }}
                            <span class="font-normal text-sm text-slate-600">({{ $application->email }})</span>
                        </h1>

                        @if ($application->type === 'collaboration' && $application->organization)
                            <p class="text-xs sm:text-sm text-slate-600">
                                Nama organisasi: {{ $application->organization }}
                            </p>
                        @endif

                        <p class="text-xs sm:text-sm text-slate-600">
                            WA: {{ $application->whatsapp }}
                        </p>
                    </div>

                    <div class="text-xs text-slate-500 whitespace-nowrap">
                        {{ $application->created_at->translatedFormat('d F Y, H:i') }}
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <h2 class="mb-2.5 text-xs font-semibold uppercase tracking-wider text-slate-400">
                    {{ $application->type === 'collaboration' ? 'Gagasan / Bentuk Kerja Sama' : 'Motivasi & Rencana Kontribusi' }}
                </h2>
                <div class="whitespace-pre-line text-sm leading-relaxed text-slate-800">
                    {{ $application->motivation }}
                </div>

                @if ($application->availability)
                    <div class="mt-5 rounded-xl bg-slate-50 p-3.5 text-xs text-slate-600">
                        <span class="font-semibold text-slate-800">Ketersediaan Waktu:</span> {{ $application->availability }}
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection