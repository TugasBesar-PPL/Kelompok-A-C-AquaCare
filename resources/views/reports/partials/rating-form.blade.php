@php
    $selectedRating = (int) old('rating', 0);
    $ratingLabels = [
        1 => 'Sangat Tidak Puas',
        2 => 'Tidak Puas',
        3 => 'Cukup Puas',
        4 => 'Puas',
        5 => 'Sangat Puas',
    ];
@endphp

<section id="rating-section" class="mb-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm md:p-8">
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-cyan-600">
                Penilaian Kepuasan Warga
            </p>
            <h2 class="mt-1 text-lg font-bold text-slate-900">
                Beri Penilaian Penanganan Laporan
            </h2>
            <p class="mt-1 text-sm leading-6 text-slate-600">
                Laporan Anda telah selesai ditangani. Bagikan penilaian Anda untuk membantu meningkatkan kualitas layanan AquaCare.
            </p>
        </div>

        <span class="inline-flex items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">
            <i class="fa-solid fa-circle-check"></i>
            Laporan Selesai
        </span>
    </div>

    <form action="{{ route('reports.rating.store', $report->laporan_id) }}"
          method="POST"
          class="space-y-5"
          data-rating-form>
        @csrf

        <div>
            <label class="mb-2 block text-xs font-bold uppercase tracking-wider text-slate-500">
                Skor Kepuasan <span class="text-rose-500">*</span>
            </label>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-1.5" role="radiogroup" aria-label="Pilih rating bintang 1 sampai 5" data-star-group>
                    @for ($star = 1; $star <= 5; $star++)
                        <label class="group cursor-pointer rounded-lg p-1.5 transition hover:bg-amber-50 focus-within:ring-2 focus-within:ring-cyan-500/40"
                               data-star-value="{{ $star }}"
                               title="{{ $star }} Bintang - {{ $ratingLabels[$star] }}">
                            <input type="radio"
                                   name="rating"
                                   value="{{ $star }}"
                                   class="sr-only"
                                   {{ $selectedRating === $star ? 'checked' : '' }}
                                   required>
                            <i class="fa-solid fa-star text-2xl transition {{ $selectedRating >= $star ? 'text-amber-400' : 'text-slate-300' }}"
                               data-star-icon></i>
                            <span class="sr-only">{{ $star }} Bintang ({{ $ratingLabels[$star] }})</span>
                        </label>
                    @endfor
                </div>

                <span class="inline-flex items-center rounded-lg bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700"
                      data-rating-label>
                    {{ $selectedRating >= 1 && $selectedRating <= 5 ? $selectedRating . '/5 — ' . $ratingLabels[$selectedRating] : 'Pilih 1 sampai 5 bintang' }}
                </span>
            </div>

            @error('rating')
                <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-600">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div>
            <div class="mb-2 flex items-center justify-between gap-2">
                <label for="rating-komentar" class="text-xs font-bold uppercase tracking-wider text-slate-500">
                    Komentar / Masukan <span class="font-normal normal-case text-slate-400">(Opsional)</span>
                </label>
                <span class="text-xs text-slate-400" data-char-count>
                    {{ mb_strlen((string) old('komentar', '')) }} / 1000
                </span>
            </div>

            <textarea id="rating-komentar"
                      name="komentar"
                      rows="3"
                      maxlength="1000"
                      placeholder="Ceritakan pengalaman Anda terkait kecepatan respons dan hasil penanganan petugas..."
                      class="w-full rounded-xl border {{ $errors->has('komentar') ? 'border-rose-300 focus:border-rose-500 focus:ring-rose-500/20' : 'border-slate-200 focus:border-cyan-500 focus:ring-cyan-500/20' }} bg-white px-4 py-3 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2"
                      data-rating-comment>{{ old('komentar') }}</textarea>

            @error('komentar')
                <p class="mt-2 flex items-center gap-1.5 text-xs font-medium text-rose-600">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <span>{{ $message }}</span>
                </p>
            @enderror
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 pt-4">
            <p class="text-xs text-slate-500">
                <i class="fa-solid fa-circle-info mr-1 text-slate-400"></i>
                Penilaian hanya dapat dikirim 1 kali untuk setiap laporan yang selesai.
            </p>

            <button type="submit"
                    data-rating-submit
                    class="inline-flex items-center gap-2 rounded-xl bg-cyan-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-cyan-700 focus:outline-none focus:ring-2 focus:ring-cyan-500/40 disabled:cursor-not-allowed disabled:opacity-60">
                <i class="fa-solid fa-paper-plane text-xs" data-rating-submit-icon></i>
                <span data-rating-submit-text>Kirim Penilaian</span>
            </button>
        </div>
    </form>
</section>

<script>
    (function () {
        const form = document.querySelector('[data-rating-form]');
        if (!form) return;

        const labels = {
            1: '1/5 — Sangat Tidak Puas',
            2: '2/5 — Tidak Puas',
            3: '3/5 — Cukup Puas',
            4: '4/5 — Puas',
            5: '5/5 — Sangat Puas',
        };

        const starLabels = Array.from(form.querySelectorAll('[data-star-value]'));
        const ratingText = form.querySelector('[data-rating-label]');
        const commentInput = form.querySelector('[data-rating-comment]');
        const charCount = form.querySelector('[data-char-count]');

        const getSelectedValue = () => {
            const checked = form.querySelector('input[name="rating"]:checked');
            return checked ? parseInt(checked.value, 10) : 0;
        };

        const paintStars = (activeValue) => {
            starLabels.forEach((label) => {
                const val = parseInt(label.dataset.starValue, 10);
                const icon = label.querySelector('[data-star-icon]');
                if (!icon) return;
                icon.classList.toggle('text-amber-400', val <= activeValue);
                icon.classList.toggle('text-slate-300', val > activeValue);
            });

            if (ratingText) {
                ratingText.textContent = labels[activeValue] || 'Pilih 1 sampai 5 bintang';
            }
        };

        starLabels.forEach((label) => {
            const value = parseInt(label.dataset.starValue, 10);
            const radio = label.querySelector('input[name="rating"]');

            label.addEventListener('mouseenter', () => paintStars(value));
            label.addEventListener('mouseleave', () => paintStars(getSelectedValue()));

            if (radio) {
                radio.addEventListener('change', () => paintStars(getSelectedValue()));
            }
        });

        paintStars(getSelectedValue());

        if (commentInput && charCount) {
            const updateCount = () => {
                charCount.textContent = `${commentInput.value.length} / 1000`;
            };
            commentInput.addEventListener('input', updateCount);
            updateCount();
        }

        form.addEventListener('submit', () => {
            const submitBtn = form.querySelector('[data-rating-submit]');
            const submitIcon = form.querySelector('[data-rating-submit-icon]');
            const submitText = form.querySelector('[data-rating-submit-text]');

            if (submitBtn && !submitBtn.disabled) {
                submitBtn.disabled = true;
                if (submitIcon) {
                    submitIcon.className = 'fa-solid fa-spinner fa-spin text-xs';
                }
                if (submitText) {
                    submitText.textContent = 'Mengirim...';
                }
            }
        });
    })();
</script>
