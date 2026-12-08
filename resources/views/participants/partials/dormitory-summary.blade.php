{{-- RINCIAN TAGIHAN ASRAMA TERBARU --}}
<section class="bg-white rounded-2xl border border-gray-200 shadow-sm p-5 sm:p-6 mb-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-xl bg-amber-100 flex items-center justify-center text-2xl">
                🏠
            </div>
            <div>
                <h2 class="text-lg sm:text-xl font-bold text-gray-800">Rincian Tagihan Asrama</h2>
                <p class="text-sm text-gray-500">Tagihan asrama terbaru yang tercatat pada akun Anda.</p>
            </div>
        </div>

        <a href="{{ route('participant.invoices.index') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 rounded-xl bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100 text-sm font-semibold transition">
            Lihat Semua Tagihan <span aria-hidden="true">→</span>
        </a>
    </div>

    @if (($dormitorySummary['count'] ?? 0) > 0)
        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="font-semibold text-gray-800">Riwayat Tagihan Asrama</h3>
            @if (($dormitorySummary['unpaid_count'] ?? 0) > 0)
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700">
                    {{ $dormitorySummary['unpaid_count'] }} tagihan belum lunas
                </span>
            @else
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">
                    Semua tagihan asrama lunas
                </span>
            @endif
        </div>

        @php
            $namaBulanAsrama = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
        @endphp

        <div class="divide-y divide-gray-100 border border-gray-100 rounded-xl overflow-hidden">
            @foreach ($latestDormitoryCharges as $charge)
                @php
                    $nilaiTagihanAsrama = (float) $charge->amount;
                    $nilaiDibayarAsrama = (float) $charge->paid_amount;
                    $sisaTagihanAsrama = max(0, $nilaiTagihanAsrama - $nilaiDibayarAsrama);
                    $statusLunasAsrama = $charge->status === 'Lunas' || $sisaTagihanAsrama <= 0;
                    $statusSebagianAsrama = !$statusLunasAsrama && $nilaiDibayarAsrama > 0;
                @endphp

                <div class="p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="font-semibold text-gray-800">
                                {{ $namaBulanAsrama[(int) $charge->billing_month] ?? ('Bulan ' . $charge->billing_month) }}
                                {{ $charge->billing_year }}
                            </p>

                            @if ($statusLunasAsrama)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Lunas</span>
                            @elseif ($statusSebagianAsrama)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-yellow-100 text-yellow-700">Sebagian</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-red-100 text-red-700">Belum Bayar</span>
                            @endif
                        </div>
                        <p class="text-xs text-gray-500 mt-1">
                            {{ $charge->invoice_number }}
                            @if (!empty($charge->fee_name))
                                <span class="mx-1">·</span>{{ $charge->fee_name }}
                            @endif
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-3 lg:min-w-[390px]">
                        <div>
                            <p class="text-[11px] text-gray-500">Tagihan</p>
                            <p class="text-sm font-semibold text-gray-800 tabular-nums">Rp {{ number_format($nilaiTagihanAsrama, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-500">Dibayar</p>
                            <p class="text-sm font-semibold text-green-700 tabular-nums">Rp {{ number_format($nilaiDibayarAsrama, 0, ',', '.') }}</p>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-500">Sisa</p>
                            <p class="text-sm font-semibold {{ $sisaTagihanAsrama > 0 ? 'text-amber-700' : 'text-gray-800' }} tabular-nums">Rp {{ number_format($sisaTagihanAsrama, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if (($dormitorySummary['count'] ?? 0) > $latestDormitoryCharges->count())
            <p class="text-xs text-gray-500 mt-3">
                Menampilkan {{ $latestDormitoryCharges->count() }} tagihan terbaru dari {{ $dormitorySummary['count'] }} tagihan asrama.
                <a href="{{ route('participant.invoices.index') }}" class="font-semibold text-indigo-600 hover:text-indigo-800">Lihat semuanya</a>
            </p>
        @endif
    @else
        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 px-4 py-6 text-center">
            <p class="font-medium text-gray-700">Belum ada tagihan asrama.</p>
            <p class="text-sm text-gray-500 mt-1">Tagihan asrama akan muncul di sini setelah diterbitkan oleh admin.</p>
        </div>
    @endif
</section>
