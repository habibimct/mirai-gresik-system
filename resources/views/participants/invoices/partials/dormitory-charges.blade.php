{{-- ================================================================
     TAGIHAN ASRAMA - AKUN PESERTA
     Tampilan Tailwind mengikuti halaman Tagihan Saya.
     Data harus sudah dibatasi oleh controller berdasarkan peserta login.
     ================================================================ --}}

<section class="mt-8 space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="text-xl font-bold text-gray-800 flex items-center gap-2">
                <span aria-hidden="true">🏠</span>
                Tagihan Asrama
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Tagihan bulanan asrama, terpisah dari tagihan program.
            </p>
        </div>
        <span class="inline-flex w-fit items-center rounded-full bg-indigo-50 text-indigo-700 px-3 py-1.5 text-xs font-semibold">
            Tagihan Bulanan
        </span>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Total Tagihan Asrama</p>
            <p class="mt-2 text-xl font-bold text-gray-900">
                Rp {{ number_format((float) ($dormitorySummary['total'] ?? 0), 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Sudah Dibayar</p>
            <p class="mt-2 text-xl font-bold text-green-700">
                Rp {{ number_format((float) ($dormitorySummary['paid'] ?? 0), 0, ',', '.') }}
            </p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm">
            <p class="text-sm text-gray-500">Sisa Tagihan</p>
            <p class="mt-2 text-xl font-bold text-indigo-700">
                Rp {{ number_format((float) ($dormitorySummary['remaining'] ?? 0), 0, ',', '.') }}
            </p>
        </div>
    </div>

    @if (($dormitoryCharges ?? collect())->isNotEmpty())
        @php
            $dormitoryMonthNames = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
                5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
                9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
        @endphp

        <div class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm">
            <div class="border-b border-gray-100 px-5 py-4">
                <h3 class="font-semibold text-gray-800">Riwayat Tagihan Asrama</h3>
                <p class="mt-1 text-xs text-gray-500">Daftar tagihan berdasarkan periode bulanan.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="whitespace-nowrap px-4 py-3 text-left font-semibold text-gray-600">No. Tagihan</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left font-semibold text-gray-600">Periode</th>
                            <th class="whitespace-nowrap px-4 py-3 text-left font-semibold text-gray-600">Jenis</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-600">Tagihan</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-600">Dibayar</th>
                            <th class="whitespace-nowrap px-4 py-3 text-right font-semibold text-gray-600">Sisa</th>
                            <th class="whitespace-nowrap px-4 py-3 text-center font-semibold text-gray-600">Status</th>
                            <th class="whitespace-nowrap px-4 py-3 text-center font-semibold text-gray-600">Riwayat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach ($dormitoryCharges as $charge)
                            @php
                                $chargeRemaining = max(0, (float) $charge->amount - (float) $charge->paid_amount);
                                $chargeMonth = $dormitoryMonthNames[(int) $charge->billing_month] ?? 'Periode';
                            @endphp
                            <tr class="align-middle hover:bg-gray-50">
                                <td class="whitespace-nowrap px-4 py-4 font-semibold text-gray-800">
                                    {{ $charge->invoice_number }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-gray-600">
                                    {{ $chargeMonth }} {{ $charge->billing_year }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-gray-600">
                                    {{ $charge->fee_name }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-gray-800">
                                    Rp {{ number_format((float) $charge->amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right text-green-700">
                                    Rp {{ number_format((float) $charge->paid_amount, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-right font-semibold text-gray-800">
                                    Rp {{ number_format($chargeRemaining, 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-4 py-4 text-center">
                                    @if ($charge->status === 'Lunas' || $chargeRemaining <= 0)
                                        <span class="inline-flex rounded-full bg-green-100 px-2.5 py-1 text-xs font-semibold text-green-700">Lunas</span>
                                    @elseif ($charge->status === 'Sebagian' || (float) $charge->paid_amount > 0)
                                        <span class="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-700">Sebagian</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-1 text-xs font-semibold text-red-700">Belum Bayar</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 text-center">
                                    <details class="text-left">
                                        <summary class="cursor-pointer list-none whitespace-nowrap rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">
                                            Lihat Riwayat
                                        </summary>
                                        <div class="mt-2 w-72 max-w-[70vw] rounded-xl border border-gray-200 bg-white p-4 text-left shadow-sm">
                                            <p class="mb-3 font-semibold text-gray-800">Pembayaran {{ $charge->invoice_number }}</p>
                                            @if ($charge->payments->isNotEmpty())
                                                <div class="space-y-3">
                                                    @foreach ($charge->payments as $payment)
                                                        <div class="border-b border-gray-100 pb-3 last:border-0 last:pb-0">
                                                            <div class="flex items-start justify-between gap-3">
                                                                <span class="text-xs text-gray-500">
                                                                    {{ $payment->payment_date ? $payment->payment_date->format('d/m/Y') : '-' }}
                                                                </span>
                                                                <strong class="text-sm text-green-700">
                                                                    Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                                                                </strong>
                                                            </div>
                                                            <p class="mt-1 text-xs text-gray-600">
                                                                Metode: {{ $payment->payment_method ?: '-' }}
                                                            </p>
                                                            @if ($payment->reference)
                                                                <p class="mt-1 break-words text-xs text-gray-500">Referensi: {{ $payment->reference }}</p>
                                                            @endif
                                                            @if ($payment->notes)
                                                                <p class="mt-1 break-words text-xs text-gray-500">Catatan: {{ $payment->notes }}</p>
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-xs text-gray-500">Belum ada pembayaran yang tercatat.</p>
                                            @endif
                                        </div>
                                    </details>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center">
            <div class="text-4xl" aria-hidden="true">🏠</div>
            <h3 class="mt-3 font-semibold text-gray-800">Belum Ada Tagihan Asrama</h3>
            <p class="mx-auto mt-1 max-w-lg text-sm text-gray-500">
                Tagihan Asrama akan tampil di sini setelah Anda terdaftar sebagai penghuni aktif dan tagihan bulanan dibuat oleh sistem.
            </p>
        </div>
    @endif

    <p class="text-xs leading-5 text-gray-500">
        Informasi pembayaran pada halaman ini merupakan riwayat tagihan. Pencatatan pembayaran Asrama dilakukan oleh petugas LPK melalui Manajemen Asrama.
    </p>
</section>
