@extends('layouts.admin')

@section('title', $meta['title'] . ' | Join Us')
@section('page_title', 'Join Us')

@section('content')
    @php
        $canManageJoinUs = Auth::user()->canManage('join_us');
    @endphp

    @if (session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center justify-between shadow-xs">
            <div class="flex items-center gap-2.5">
                <i class="fa-solid fa-circle-check text-emerald-600 text-base"></i>
                <span class="font-medium">{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 cursor-pointer">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>
    @endif

    <div class="mb-6 sm:mb-8">
        <a href="{{ route('admin.join-us.index') }}" class="inline-flex items-center gap-2 text-xs font-semibold text-[#0A2373] hover:underline mb-3">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
            <span>Kembali ke Join Us</span>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
            {{ $meta['title'] }}
        </h1>
        <p class="text-xs sm:text-sm text-slate-500 mt-1">
            {{ $meta['subtitle'] }}
        </p>
    </div>

    <!-- Data Table Card (Konsisten dengan Publikasi) -->
    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-xs overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex items-center justify-between">
            <div class="text-xs sm:text-sm font-semibold text-slate-800">
                Total Pengajuan: <span class="text-[#0A2373] font-bold">{{ $applications->total() }}</span> entri
            </div>
            <div class="text-xs text-slate-500 font-['Poppins']">
                Halaman {{ $applications->currentPage() }} dari {{ max(1, $applications->lastPage()) }}
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs sm:text-sm">
                <thead class="bg-slate-50 text-slate-500 font-medium border-b border-slate-200/80">
                    <tr>
                        <th class="px-4 sm:px-6 py-3.5 w-28 text-center">Status</th>
                        <th class="px-4 sm:px-6 py-3.5">Pengirim</th>
                        <th class="px-4 sm:px-6 py-3.5 w-44">WhatsApp</th>
                        @if ($type === 'collaboration')
                            <th class="px-4 sm:px-6 py-3.5">Organisasi / Institusi</th>
                        @endif
                        <th class="px-4 sm:px-6 py-3.5 w-44">Waktu Kirim</th>
                        <th class="px-4 sm:px-6 py-3.5 w-28 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    @forelse ($applications as $application)
                        @php
                            $isUnread = $application->status === 'baru';
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition group {{ $isUnread ? 'bg-[#E8EEF8]/25' : '' }}">
                            <!-- Status -->
                            <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                @if ($isUnread)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-[#E8EEF8] text-[#0A2373] border border-[#0A2373]/15">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#0A2373]"></span>
                                        Baru
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                                        Dibaca
                                    </span>
                                @endif
                            </td>

                            <!-- Pengirim -->
                            <td class="px-4 sm:px-6 py-4">
                                <div class="font-semibold text-slate-900 group-hover:text-[#0A2373] transition">
                                    {{ $application->name }}
                                </div>
                                <div class="text-xs text-slate-500 mt-0.5">
                                    {{ $application->email }}
                                </div>
                            </td>

                            <!-- WhatsApp -->
                            <td class="px-4 sm:px-6 py-4 text-xs text-slate-600 whitespace-nowrap">
                                {{ $application->whatsapp }}
                            </td>

                            <!-- Organisasi (khusus kerja sama) -->
                            @if ($type === 'collaboration')
                                <td class="px-4 sm:px-6 py-4 text-xs sm:text-sm text-slate-700">
                                    {{ $application->organization ?: '-' }}
                                </td>
                            @endif

                            <!-- Waktu Kirim -->
                            <td class="px-4 sm:px-6 py-4 text-xs text-slate-500 whitespace-nowrap">
                                {{ $application->created_at->translatedFormat('d F Y, H:i') }}
                            </td>

                            <!-- Aksi: Mata (Detail) & Tong Sampah (Hapus) -->
                            <td class="px-4 sm:px-6 py-4 text-center whitespace-nowrap">
                                <div class="inline-flex items-center gap-1">
                                    <a
                                        href="{{ route('admin.join-us.applications.show', $application->id) }}"
                                        class="p-2 rounded-lg text-slate-400 hover:text-[#0A2373] hover:bg-slate-100 transition"
                                        title="Lihat detail"
                                    >
                                        <i class="fa-regular fa-eye text-xs"></i>
                                    </a>

                                    @if ($canManageJoinUs)
                                        <form action="{{ route('admin.join-us.applications.destroy', $application->id) }}" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus pengajuan dari &quot;{{ addslashes($application->name) }}&quot;?')">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="p-2 rounded-lg text-slate-400 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                title="Hapus pengajuan"
                                            >
                                                <i class="fa-regular fa-trash-can text-xs"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $type === 'collaboration' ? 6 : 5 }}" class="px-6 py-12 text-center text-slate-400 text-xs sm:text-sm">
                                <div class="w-12 h-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                    <i class="fa-regular fa-envelope-open text-lg"></i>
                                </div>
                                Belum ada pengajuan yang masuk pada kategori ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if ($applications->hasPages())
            <div class="p-4 sm:p-5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-slate-500">
                <div>
                    Menampilkan {{ $applications->firstItem() ?? 0 }} sampai {{ $applications->lastItem() ?? 0 }} dari {{ $applications->total() }} entri
                </div>
                <div>
                    {{ $applications->links() }}
                </div>
            </div>
        @else
            <div class="p-4 sm:p-5 border-t border-slate-100 text-xs text-slate-500">
                Menampilkan seluruh {{ $applications->total() }} entri pengajuan
            </div>
        @endif
    </div>
@endsection