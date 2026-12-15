/* Dashboard admin: grafik batang progres pengadaan & kesiapan + filter tahun. */
(function () {
    'use strict';

    const t = window.ovhText ?? (label => label);
    const dateLocale = document.documentElement.lang === 'en' ? 'en-GB' : 'id-ID';

    var COLORS = { barang: '#102a4c', jasa: '#19a69b', capex: '#ecd3a8' };
    var LABELS = { barang: t("Barang"), jasa: t("Jasa"), capex: 'Capex' };

    // Plugin kecil untuk menulis nilai persen di atas setiap batang.
    var valueLabelPlugin = {
        id: 'adashValueLabels',
        afterDatasetsDraw: function (chart) {
            var ctx = chart.ctx;
            ctx.save();
            ctx.font = '500 9px Poppins, system-ui, sans-serif';
            ctx.fillStyle = '#102a4c';
            ctx.textAlign = 'center';
            ctx.textBaseline = 'bottom';
            chart.data.datasets.forEach(function (dataset, i) {
                var meta = chart.getDatasetMeta(i);
                if (meta.hidden) {
                    return;
                }
                meta.data.forEach(function (bar, index) {
                    var value = dataset.data[index];
                    if (value === null || value === undefined) {
                        return;
                    }
                    ctx.fillText(value + '%', bar.x, bar.y - 2);
                });
            });
            ctx.restore();
        }
    };

    function renderChart(canvas) {
        var payload;
        try {
            payload = JSON.parse(canvas.getAttribute('data-adash-chart') || '{}');
        } catch (error) {
            return;
        }

        var datasets = ['barang', 'jasa', 'capex'].map(function (key) {
            return {
                label: LABELS[key],
                data: payload[key] || [],
                backgroundColor: COLORS[key],
                borderRadius: 2,
                barPercentage: 0.82,
                categoryPercentage: 0.72
            };
        });

        new window.Chart(canvas, {
            type: 'bar',
            data: { labels: payload.labels || [], datasets: datasets },
            plugins: [valueLabelPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 14 } },
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        ticks: {
                            stepSize: 20,
                            color: '#102a4c',
                            font: { size: 9, family: 'Poppins' },
                            callback: function (value) { return value + '%'; }
                        },
                        grid: { color: 'rgba(16, 42, 76, .12)' },
                        border: { display: false }
                    },
                    x: {
                        ticks: { color: '#102a4c', font: { size: 9, weight: '500', family: 'Poppins' } },
                        grid: { display: false },
                        border: { color: 'rgba(16, 42, 76, .25)' }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { boxWidth: 9, boxHeight: 9, color: '#102a4c', font: { size: 9, family: 'Poppins' }, padding: 14 }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (context) {
                                return context.dataset.label + ': ' + (context.raw === null ? '-' : context.raw + '%');
                            }
                        }
                    }
                }
            }
        });
    }

    // ---------------------------------------------------------------------
    // Modal Kelola Informasi / Catatan (tersimpan di server: OverhaulNote)
    // ---------------------------------------------------------------------
    var PAGE_SIZE = 5;
    var MIN_ROWS = 6;
    var MAX_LENGTH = 500;

    function todayIso() {
        var now = new Date();
        var offset = now.getTimezoneOffset() * 60000;
        return new Date(now.getTime() - offset).toISOString().slice(0, 10);
    }

    function formatDate(iso) {
        var parts = String(iso || '').split('-');
        if (parts.length !== 3) {
            return iso || '';
        }
        var date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
        try {
            return new Intl.DateTimeFormat(dateLocale, { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
        } catch (error) {
            return iso;
        }
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, function (char) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char];
        });
    }

    function confirmDelete() {
        if (window.Swal && typeof window.Swal.fire === 'function') {
            return window.Swal.fire({
                title: t("Hapus catatan?"),
                text: t("Catatan yang dihapus tidak dapat dikembalikan."),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: t("Hapus"),
                cancelButtonText: 'Batal',
                confirmButtonColor: '#d62f3c'
            }).then(function (result) { return result.isConfirmed; });
        }

        return Promise.resolve(window.confirm(t("Hapus catatan ini?")));
    }

    function initNotes() {
        var modal = document.getElementById('adashNotesModal');
        if (!modal) {
            return;
        }

        var form = modal.querySelector('[data-adash-notes-form]');
        var dateInput = modal.querySelector('[data-adash-notes-date]');
        var textInput = modal.querySelector('[data-adash-notes-text]');
        var counter = modal.querySelector('[data-adash-notes-count]');
        var errorBox = modal.querySelector('[data-adash-notes-error]');
        var modeBox = modal.querySelector('[data-adash-notes-mode]');
        var newButton = modal.querySelector('[data-adash-notes-new]');
        var searchInput = modal.querySelector('[data-adash-notes-search]');
        var rowsBody = modal.querySelector('[data-adash-notes-rows]');
        var summary = modal.querySelector('[data-adash-notes-summary]');
        var pager = modal.querySelector('[data-adash-notes-pager]');
        var pdfButton = modal.querySelector('[data-adash-notes-pdf]');
        var printButton = modal.querySelector('[data-adash-notes-print]');

        if (!form || !dateInput || !textInput || !rowsBody) {
            return;
        }

        var notes = [];
        try {
            notes = JSON.parse(modal.getAttribute('data-adash-notes') || '[]');
        } catch (error) {
            notes = [];
        }

        // Catatan tersimpan di server (modul Rencana Overhaul & Pengadaan). Endpoint dijaga hak akses ubah.
        var apiBase = modal.getAttribute('data-adash-notes-api') || '';
        var sources = {};
        try {
            sources = JSON.parse(modal.getAttribute('data-adash-note-sources') || '{}');
        } catch (error) {
            sources = {};
        }
        var contextSelect = modal.querySelector('[data-adash-notes-context]');
        var newsList = document.querySelector('[data-adash-news]');
        var busy = false;

        var state = { query: '', page: 1, editingId: null };

        function sourceOf(context) {
            return sources[context] || { title: context, icon: 'bi-info-circle', variant: 'jadwal' };
        }

        function flattenNotes(byContext) {
            var list = [];
            Object.keys(byContext || {}).forEach(function (context) {
                (byContext[context] || []).forEach(function (note) {
                    list.push({ id: String(note.id), context: context, date: note.date, text: note.text });
                });
            });
            return list.sort(function (a, b) {
                if (a.date === b.date) {
                    return Number(b.id) - Number(a.id);
                }
                return a.date < b.date ? 1 : -1;
            });
        }

        function request(method, path, payload) {
            var token = document.querySelector('meta[name="csrf-token"]');
            return fetch(apiBase + path, {
                method: method,
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': token ? token.content : '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: payload === undefined ? undefined : JSON.stringify(payload)
            }).then(function (response) {
                if (response.status === 204) {
                    return { ok: true, status: 204, body: null };
                }
                return response.json().catch(function () { return null; }).then(function (body) {
                    return { ok: response.ok, status: response.status, body: body };
                });
            }).catch(function () {
                return { ok: false, status: 0, body: null };
            });
        }

        function failureMessage(result) {
            var body = result.body || {};
            if (result.status === 0) { return t("Tidak dapat terhubung ke server. Periksa koneksi lalu coba lagi."); }
            if (result.status === 401 || result.status === 419) { return t("Sesi berakhir. Muat ulang halaman lalu coba lagi."); }
            if (result.status === 403) { return t("Anda tidak memiliki akses untuk mengubah informasi."); }
            if (result.status === 404) { return t("Catatan tidak ditemukan atau sudah dihapus."); }
            if (result.status === 429) { return t("Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi."); }
            if (result.status === 422 && body.errors) {
                var first = Object.keys(body.errors)[0];
                return body.errors[first][0];
            }
            return body.message || t("Terjadi kesalahan pada server. Silakan coba lagi.");
        }

        function reload() {
            return request('GET', '/data').then(function (result) {
                if (result.ok && result.body && result.body.data) {
                    notes = flattenNotes(result.body.data.notes);
                }
                return result;
            });
        }

        function shortDate(iso) {
            var parts = String(iso || '').split('-');
            return parts.length === 3 ? parts[2] + '/' + parts[1] + '/' + parts[0] : (iso || '');
        }

        // Card Informasi di dashboard: 3 catatan terbaru dari semua tab.
        function renderNews() {
            if (!newsList) {
                return;
            }
            newsList.innerHTML = '';
            var latest = notes.slice(0, 3);
            if (!latest.length) {
                var empty = document.createElement('li');
                empty.className = 'adash-info-empty';
                empty.textContent = t("Belum ada informasi.");
                newsList.appendChild(empty);
                return;
            }
            latest.forEach(function (note) {
                var source = sourceOf(note.context);
                var item = document.createElement('li');
                item.className = 'adash-info-item adash-info-item--' + source.variant;
                var iconWrap = document.createElement('span');
                iconWrap.className = 'adash-info-icon';
                iconWrap.setAttribute('aria-hidden', 'true');
                var iconEl = document.createElement('i');
                iconEl.className = 'bi ' + source.icon;
                iconWrap.appendChild(iconEl);
                var body = document.createElement('div');
                body.className = 'adash-info-body';
                var meta = document.createElement('div');
                meta.className = 'adash-info-meta';
                var title = document.createElement('strong');
                title.textContent = source.title;
                var time = document.createElement('time');
                time.textContent = shortDate(note.date);
                time.setAttribute('datetime', note.date);
                meta.appendChild(title);
                meta.appendChild(time);
                var text = document.createElement('p');
                text.textContent = note.text;
                body.appendChild(meta);
                body.appendChild(text);
                item.appendChild(iconWrap);
                item.appendChild(body);
                newsList.appendChild(item);
            });
        }

        function filteredNotes() {
            var query = state.query.trim().toLowerCase();
            if (!query) {
                return notes;
            }
            return notes.filter(function (note) {
                return note.text.toLowerCase().indexOf(query) !== -1
                    || formatDate(note.date).toLowerCase().indexOf(query) !== -1
                    || sourceOf(note.context).title.toLowerCase().indexOf(query) !== -1;
            });
        }

        function updateCounter() {
            if (counter) {
                counter.textContent = String(textInput.value.length);
            }
        }

        function showError(message) {
            if (!errorBox) {
                return;
            }
            errorBox.textContent = message || '';
            errorBox.hidden = !message;
        }

        function resetForm() {
            state.editingId = null;
            dateInput.value = todayIso();
            textInput.value = '';
            if (contextSelect) {
                contextSelect.disabled = false;
            }
            dateInput.classList.remove('is-invalid');
            textInput.classList.remove('is-invalid');
            if (modeBox) {
                modeBox.hidden = true;
            }
            showError('');
            updateCounter();
        }

        function makeCell(className, content) {
            var cell = document.createElement('td');
            if (className) {
                cell.className = className;
            }
            if (content !== undefined) {
                cell.textContent = content;
            }
            return cell;
        }

        function makeIconButton(kind, icon, label, id) {
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'adash-notes-icon-btn adash-notes-icon-btn--' + kind;
            button.setAttribute('aria-label', label);
            button.title = label;
            button.setAttribute('data-note-' + kind, String(id));
            var i = document.createElement('i');
            i.className = 'bi ' + icon;
            i.setAttribute('aria-hidden', 'true');
            button.appendChild(i);
            return button;
        }

        function render() {
            var list = filteredNotes();
            var totalPages = Math.max(1, Math.ceil(list.length / PAGE_SIZE));
            state.page = Math.min(Math.max(1, state.page), totalPages);
            var start = (state.page - 1) * PAGE_SIZE;
            var pageItems = list.slice(start, start + PAGE_SIZE);

            rowsBody.innerHTML = '';

            if (list.length === 0) {
                var emptyRow = document.createElement('tr');
                emptyRow.className = 'is-empty';
                var emptyCell = makeCell('', state.query ? t("Tidak ada catatan yang cocok dengan pencarian.") : t("Belum ada catatan."));
                emptyCell.colSpan = 4;
                emptyRow.appendChild(emptyCell);
                rowsBody.appendChild(emptyRow);
            }

            pageItems.forEach(function (note, index) {
                var row = document.createElement('tr');
                if (note.id === state.editingId) {
                    row.className = 'is-editing';
                }
                row.appendChild(makeCell('is-no', String(start + index + 1)));
                row.appendChild(makeCell('is-date', formatDate(note.date)));
                var textCell = makeCell('');
                var badge = document.createElement('span');
                badge.className = 'adash-notes-source adash-notes-source--' + sourceOf(note.context).variant;
                badge.textContent = sourceOf(note.context).title;
                textCell.appendChild(badge);
                textCell.appendChild(document.createTextNode(note.text));
                row.appendChild(textCell);
                var actionCell = makeCell('is-action');
                var actions = document.createElement('div');
                actions.className = 'adash-notes-row-actions';
                actions.appendChild(makeIconButton('edit', 'bi-pencil', t("Ubah catatan"), note.id));
                actions.appendChild(makeIconButton('delete', 'bi-trash3', t("Hapus catatan"), note.id));
                actionCell.appendChild(actions);
                row.appendChild(actionCell);
                rowsBody.appendChild(row);
            });

            var rendered = Math.max(pageItems.length, list.length === 0 ? 1 : 0);
            for (var f = rendered; f < MIN_ROWS; f++) {
                var filler = document.createElement('tr');
                filler.className = 'is-filler';
                filler.setAttribute('aria-hidden', 'true');
                var fillerCell = makeCell('', '-');
                fillerCell.colSpan = 4;
                filler.appendChild(fillerCell);
                rowsBody.appendChild(filler);
            }

            if (summary) {
                summary.textContent = list.length === 0
                    ? t("Menampilkan 0 catatan")
                    : t('Menampilkan :start–:end dari :total catatan', { start: start + 1, end: start + pageItems.length, total: list.length });
            }

            if (pager) {
                pager.innerHTML = '';
                var addPage = function (label, page, opts) {
                    var button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'adash-notes-page' + (opts.active ? ' is-active' : '');
                    button.disabled = !!opts.disabled;
                    button.setAttribute('data-note-page', String(page));
                    if (opts.ariaLabel) {
                        button.setAttribute('aria-label', opts.ariaLabel);
                    }
                    if (opts.active) {
                        button.setAttribute('aria-current', 'page');
                    }
                    if (opts.icon) {
                        var i = document.createElement('i');
                        i.className = 'bi ' + opts.icon;
                        i.setAttribute('aria-hidden', 'true');
                        button.appendChild(i);
                    } else {
                        button.textContent = label;
                    }
                    pager.appendChild(button);
                };
                addPage('', state.page - 1, { icon: 'bi-chevron-left', disabled: state.page <= 1, ariaLabel: t("Halaman sebelumnya") });
                for (var p = 1; p <= totalPages; p++) {
                    addPage(String(p), p, { active: p === state.page });
                }
                addPage('', state.page + 1, { icon: 'bi-chevron-right', disabled: state.page >= totalPages, ariaLabel: t("Halaman berikutnya") });
            }
        }

        function startEdit(id) {
            var note = notes.find(function (item) { return item.id === id; });
            if (!note) {
                return;
            }
            state.editingId = id;
            dateInput.value = note.date;
            textInput.value = note.text;
            if (contextSelect) {
                // Kategori (tab asal) tidak berubah saat mengedit.
                contextSelect.value = note.context;
                contextSelect.disabled = true;
            }
            if (modeBox) {
                modeBox.hidden = false;
            }
            showError('');
            updateCounter();
            render();
            textInput.focus();
        }

        function openPrintWindow(asPdf) {
            var list = filteredNotes();
            var rows = list.map(function (note, index) {
                return '<tr><td class="c">' + (index + 1) + '</td><td class="c">' + escapeHtml(formatDate(note.date)) +
                    '</td><td>' + escapeHtml(sourceOf(note.context).title) + '</td><td>' + escapeHtml(note.text) + '</td></tr>';
            }).join('') || ("<tr><td colspan=\"4\" class=\"c\">" + t("Belum ada catatan.") + "</td></tr>");

            var printWindow = window.open('', '_blank');
            if (!printWindow) {
                showError(t("Jendela cetak diblokir browser. Izinkan pop-up lalu coba lagi."));
                return;
            }

            printWindow.document.write(
                '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>Informasi / Catatan Overhaul</title>' +
                '<style>body{font-family:Arial,sans-serif;color:#102a4c;margin:24px}h1{font-size:18px;margin:0 0 4px}' +
                'p{font-size:11px;margin:0 0 16px;color:#5b6b82}table{width:100%;border-collapse:collapse;font-size:12px}' +
                'th{background:#102a4c;color:#fff;text-align:left;padding:8px}td{padding:8px;border-bottom:1px solid #dfe6ee;vertical-align:top}' +
                '.c{text-align:center;white-space:nowrap}th.c{text-align:center}@media print{th{-webkit-print-color-adjust:exact;print-color-adjust:exact}}</style>' +
                '</head><body><h1>Informasi / Catatan Overhaul PT Semen Tonasa</h1><p>Dicetak ' + escapeHtml(formatDate(todayIso())) +
                (asPdf ? ' &middot; Pilih "Simpan sebagai PDF" pada dialog cetak' : '') + '</p>' +
                ("<table><thead><tr><th class=\"c\">No</th><th class=\"c\">" + t("Tanggal") + "</th><th>" + t("Kategori") + "</th><th>" + t("Informasi/Catatan") + "</th></tr></thead><tbody>") +
                rows + '</tbody></table></body></html>'
            );
            printWindow.document.close();
            printWindow.focus();
            setTimeout(function () { printWindow.print(); }, 300);
        }

        textInput.addEventListener('input', function () {
            updateCounter();
            textInput.classList.remove('is-invalid');
        });
        dateInput.addEventListener('input', function () { dateInput.classList.remove('is-invalid'); });

        form.addEventListener('reset', function (event) {
            event.preventDefault();
            resetForm();
            render();
        });

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var date = dateInput.value;
            var text = textInput.value.trim();
            var invalid = false;

            dateInput.classList.toggle('is-invalid', !date);
            textInput.classList.toggle('is-invalid', !text);
            if (!date || !text) {
                invalid = true;
                showError(t("Tanggal dan catatan wajib diisi."));
            } else if (text.length > MAX_LENGTH) {
                invalid = true;
                textInput.classList.add('is-invalid');
                showError('Catatan maksimal ' + MAX_LENGTH + ' karakter.');
            }
            if (invalid) {
                return;
            }
            if (busy) {
                return;
            }

            var editing = state.editingId;
            var payload = { note_date: date, body: text };
            if (editing === null) {
                payload.context = contextSelect ? contextSelect.value : 'overhaul';
            }

            busy = true;
            showError('');
            request(editing === null ? 'POST' : 'PUT', editing === null ? '/notes' : '/notes/' + encodeURIComponent(editing), payload)
                .then(function (result) {
                    busy = false;
                    if (!result.ok) {
                        showError(failureMessage(result));
                        if (result.status === 404) {
                            reload().then(function () {
                                resetForm();
                                render();
                                renderNews();
                            });
                        }
                        return;
                    }

                    notes = flattenNotes(result.body && result.body.data ? result.body.data.notes : {});
                    if (editing === null) {
                        state.query = '';
                        if (searchInput) {
                            searchInput.value = '';
                        }
                        state.page = 1;
                    }
                    resetForm();
                    render();
                    renderNews();
                });
        });

        if (newButton) {
            newButton.addEventListener('click', function () {
                resetForm();
                render();
                textInput.focus();
            });
        }

        if (searchInput) {
            searchInput.addEventListener('input', function () {
                state.query = searchInput.value;
                state.page = 1;
                render();
            });
        }

        rowsBody.addEventListener('click', function (event) {
            var editButton = event.target.closest('[data-note-edit]');
            var deleteButton = event.target.closest('[data-note-delete]');

            if (editButton) {
                startEdit(editButton.getAttribute('data-note-edit'));
                return;
            }

            if (deleteButton) {
                var id = deleteButton.getAttribute('data-note-delete');
                confirmDelete().then(function (confirmed) {
                    if (!confirmed || busy) {
                        return;
                    }
                    busy = true;
                    request('DELETE', '/notes/' + encodeURIComponent(id)).then(function (result) {
                        busy = false;
                        if (!result.ok && result.status !== 404) {
                            showError(failureMessage(result));
                            return;
                        }
                        reload().then(function (reloaded) {
                            if (state.editingId === id) {
                                resetForm();
                            }
                            render();
                            renderNews();
                            showError(reloaded.ok ? '' : failureMessage(reloaded));
                        });
                    });
                });
            }
        });

        if (pager) {
            pager.addEventListener('click', function (event) {
                var button = event.target.closest('[data-note-page]');
                if (!button || button.disabled) {
                    return;
                }
                state.page = Number(button.getAttribute('data-note-page'));
                render();
            });
        }

        if (pdfButton) {
            pdfButton.addEventListener('click', function () { openPrintWindow(true); });
        }
        if (printButton) {
            printButton.addEventListener('click', function () { openPrintWindow(false); });
        }

        resetForm();
        render();
    }

    function init() {
        initNotes();

        if (typeof window.Chart === 'function') {
            document.querySelectorAll('[data-adash-chart]').forEach(renderChart);
        }

        var yearSelect = document.querySelector('[data-adash-year]');
        var filterForm = document.querySelector('[data-adash-filter]');
        if (yearSelect && filterForm) {
            yearSelect.addEventListener('change', function () {
                filterForm.submit();
            });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
