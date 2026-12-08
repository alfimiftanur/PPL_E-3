@extends('layouts.app', ['title' => 'Matriks RACI | PT Anaheim Nimbus Universal'])

@section('content')
    @php
        $roles = $raciMatrix['roles'] ?? [];
        $processes = $raciMatrix['processes'] ?? [];
    @endphp

    <div>
        <h1 class="text-[20px] sm:text-[23px] lg:text-[25px] font-display font-extrabold text-nimbus-ink tracking-tight">
            Matriks RACI
        </h1>
        <p class="text-[13px] sm:text-[13.5px] text-nimbus-slate leading-relaxed mt-1.5">
            Pembagian tanggung jawab proyek sesuai SOP, ditampilkan tetap untuk seluruh proyek.
        </p>
    </div>

    <div class="mt-4 rounded-xl border border-[#cfe0ff] bg-[#eef4ff] px-4 py-3 text-[12.5px] text-nimbus-primary">
        <strong>Tetap sesuai SOP.</strong> Matriks RACI sama untuk semua proyek dan hanya dapat dibaca (tidak dapat diubah).
    </div>

    <section class="bg-white border border-nimbus-border rounded-xl mt-5 shadow-card overflow-hidden">
        <div class="px-5 py-4 border-b border-nimbus-border">
            <h2 class="text-[15px] font-display font-bold text-nimbus-ink">Matriks RACI Proyek</h2>
            <p class="text-[12px] text-nimbus-muted mt-0.5">R: Responsible | A: Accountable | C: Consulted | I: Informed</p>
        </div>

        <div class="p-5 overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse">
                <thead>
                    <tr class="bg-[#eef4ff] text-left text-[10.5px] font-bold tracking-wider text-[#334155] uppercase">
                        <th class="py-3 px-4 rounded-l-lg">Aktivitas</th>
                        @foreach ($roles as $idx => $role)
                            <th class="py-3 px-3 text-center {{ $idx === count($roles) - 1 ? 'rounded-r-lg' : '' }}">{{ $role === 'Developer' ? 'Developer/TA' : $role }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#f1f5f9] text-[13px]">
                    @foreach ($processes as $proc)
                    <tr>
                        <td class="py-3.5 px-4 font-semibold text-nimbus-ink">{{ $proc['processName'] }}</td>
                        @foreach ($roles as $role)
                            @php($val = $proc['roles'][$role] ?? '-')
                            <td class="py-3.5 px-3 text-center">
                                @if ($val === 'A')
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#0f172a] text-white font-bold text-[11.5px]">A</span>
                                @elseif ($val === 'R')
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-nimbus-primary text-white font-bold text-[11.5px]">R</span>
                                @elseif ($val === 'C')
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#fef3c7] text-[#b45309] font-bold text-[11.5px]">C</span>
                                @elseif ($val === 'I')
                                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-md bg-[#f1f5f9] text-nimbus-slate font-bold text-[11.5px]">I</span>
                                @else
                                    <span class="text-nimbus-muted">-</span>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                    @endforeach
                </tbody>
            </table>

            <p class="text-[11.5px] text-nimbus-muted mt-4">Sumber: standar pembagian peran dan tanggung jawab proyek (SOP).</p>
        </div>
    </section>
@endsection
