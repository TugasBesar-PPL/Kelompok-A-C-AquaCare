@php
    $ratingLabels = [
        1 => 'Sangat Tidak Puas',
        2 => 'Tidak Puas',
        3 => 'Cukup Puas',
        4 => 'Puas',
        5 => 'Sangat Puas',
    ];
    $score = (int) $rating->rating;
    $scoreLabel = $ratingLabels[$score] ?? '';
@endphp

<section id="rating-section" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-cyan-600">
                Penilaian Kepuasan Warga
            </p>
            <h2 class="mt-1 text-lg font-bold text-slate-900">
                Penilaian Anda
            </h2>
            <p class="mt-1 text-sm leading-6 text-slate-600">
                Terima kasih telah memberikan penilaian atas penanganan laporan ini.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
            <i class="fa-solid fa-circle-check"></i>
            Sudah Dinilai
        </span>
    </div>

    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 md:p-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-1" aria-label="Rating {{ $score }} dari 5 bintang">
                    @for ($star = 1; $star <= 5; $star++)
                        <i class="fa-solid fa-star text-lg {{ $star <= $score ? 'text-amber-400' : 'text-slate-200' }}"></i>
                    @endfor
                </div>

                <span class="inline-flex items-center rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800 border border-amber-200">
                    {{ $score }}/5{{ $scoreLabel !== '' ? ' — ' . $scoreLabel : '' }}
                </span>
            </div>

            @if ($rating->created_at)
                <p class="text-xs text-slate-500">
                    <i class="fa-regular fa-clock mr-1 text-slate-400"></i>
                    Dinilai pada {{ $rating->created_at->format('d/m/Y H:i') }}
                </p>
            @endif
        </div>

        <div class="mt-4 border-t border-slate-200/80 pt-4">
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-slate-500">
                Komentar Anda
            </p>
            @if (filled($rating->komentar))
                <p class="whitespace-pre-line break-words text-sm leading-6 text-slate-700">{{ $rating->komentar }}</p>
            @else
                <p class="text-sm italic text-slate-400">Tidak ada komentar tambahan yang disertakan.</p>
            @endif
        </div>
    </div>

    <p class="mt-4 text-xs text-slate-500">
        <i class="fa-solid fa-lock mr-1 text-slate-400"></i>
        Penilaian ini telah tersimpan sebagai evaluasi layanan dan tidak dapat diubah kembali.
    </p>
</section>
