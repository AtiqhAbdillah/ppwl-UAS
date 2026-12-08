@extends('layouts.admin')

@section('title', 'Formulir Masuk | Join Us')
@section('page_title', 'Join Us')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <a href="{{ route('admin.join-us.index') }}" class="mb-3 inline-flex items-center gap-2 text-xs font-semibold text-[#0A2373] hover:underline">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                Kembali ke Join Us
            </a>
            <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Formulir Masuk</h1>
            <p class="mt-1 text-xs text-slate-500">Pendaftar volunteer, event, dan pengajuan kerja sama.</p>
        </div>
        <span class="text-xs text-slate-500">{{ $applications->total() }} pengajuan</span>
    </div>

    <div class="overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-xs sm:text-sm">
                <thead class="border-b border-slate-200/80 bg-slate-50 font-medium text-slate-500">
                    <tr>
                        <th class="px-5 py-3.5">Pendaftar</th>
                        <th class="px-5 py-3.5">Jenis</th>
                        <th class="px-5 py-3.5">Keterangan</th>
                        <th class="px-5 py-3.5">Tanggal masuk</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($applications as $application)
                        <tr class="align-top hover:bg-slate-50/60">
                            <td class="px-5 py-4">
                                <strong class="block font-semibold text-slate-900">{{ $application->name }}</strong>
                                <a class="mt-1 block text-xs text-[#0A2373] hover:underline" href="mailto:{{ $application->email }}">{{ $application->email }}</a>
                                <span class="mt-1 block text-xs text-slate-500">{{ $application->whatsapp }}</span>
                                @if ($application->organization)
                                    <span class="mt-1 block text-xs text-slate-500">{{ $application->organization }}</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md bg-[#E8EEF8] px-2.5 py-1 text-xs font-medium text-[#0A2373]">{{ $application->type_label }}</span>
                                @if ($application->event)
                                    <span class="mt-2 block text-xs text-slate-500">{{ $application->event->name }}</span>
                                @endif
                            </td>
                            <td class="max-w-md whitespace-pre-line px-5 py-4 text-xs leading-relaxed text-slate-600">
                                {{ $application->motivation }}
                                @if ($application->availability)
                                    <span class="mt-2 block text-slate-500">Waktu tersedia: {{ $application->availability }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-500">
                                {{ $application->created_at->translatedFormat('d F Y, H:i') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center text-slate-500">
                                <i class="fa-regular fa-envelope-open mb-3 block text-2xl text-slate-300" aria-hidden="true"></i>
                                Belum ada formulir yang dikirim.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($applications->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">{{ $applications->links() }}</div>
        @endif
    </div>
@endsection
