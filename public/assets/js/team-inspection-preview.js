(() => {
    'use strict';

    const STATUS_META = {
        verified: { label: 'Terverifikasi', color: 'success' },
        rejected: { label: 'Ditolak', color: 'danger' },
        missing: { label: 'Belum tersedia', color: 'secondary' },
        pending: { label: 'Menunggu pemeriksaan', color: 'warning' },
    };

    const DOC_PRIORITY = {
        rejected: 0,
        pending: 1,
        missing: 2,
        verified: 3,
    };

    function getStatusMeta(status) {
        return STATUS_META[status] || STATUS_META.pending;
    }

    function getDocPriority(status) {
        return Object.prototype.hasOwnProperty.call(DOC_PRIORITY, status) ? DOC_PRIORITY[status] : 1;
    }

    function getAthletePriority(rejected, pending, missing) {
        if (rejected > 0) return 0;
        if (pending > 0) return 1;
        if (missing > 0) return 2;
        return 3;
    }

    function sortDocumentGrids() {
        document.querySelectorAll('[data-doc-grid]').forEach((grid) => {
            const cols = [...grid.children].filter((el) => el.hasAttribute('data-doc-col'));
            if (!cols.length) return;
            cols.sort((a, b) => {
                const statusA = a.querySelector('[data-doc-item]')?.dataset.docStatus || 'pending';
                const statusB = b.querySelector('[data-doc-item]')?.dataset.docStatus || 'pending';
                const prioDiff = getDocPriority(statusA) - getDocPriority(statusB);
                if (prioDiff !== 0) return prioDiff;
                return Number(a.dataset.originalIndex || 0) - Number(b.dataset.originalIndex || 0);
            });
            cols.forEach((col) => {
                const item = col.querySelector('[data-doc-item]');
                if (item) {
                    item.classList.toggle('opacity-75', item.dataset.docStatus === 'verified');
                }
                grid.appendChild(col);
            });
        });
    }

    function sortAthleteCards() {
        const list = document.querySelector('[data-athlete-list]');
        if (!list || !athleteCards.length) return;
        athleteCards.sort((a, b) => {
            const prioDiff = Number(a.dataset.athletePriority ?? 3) - Number(b.dataset.athletePriority ?? 3);
            if (prioDiff !== 0) return prioDiff;
            return Number(a.dataset.originalIndex || 0) - Number(b.dataset.originalIndex || 0);
        });
        athleteCards.forEach((card, idx) => {
            list.appendChild(card);
            const isComplete = card.dataset.athleteState === 'complete';
            card.classList.toggle('opacity-75', isComplete);
            card.classList.toggle('border-success-subtle', isComplete);
            const orderBadge = card.querySelector('[data-athlete-order-badge]');
            if (orderBadge) {
                orderBadge.textContent = `Atlet ${idx + 1}`;
                orderBadge.classList.toggle('badge-subtle-success', isComplete);
                orderBadge.classList.toggle('badge-subtle-primary', !isComplete);
            }
        });
    }

    const athleteCards = [...document.querySelectorAll('[data-athlete-card]')];

    function closeOtherAthletes(activeCard) {
        athleteCards.forEach((other) => {
            if (other !== activeCard && other.open) {
                other.open = false;
            }
        });
    }

    function focusInspectionTarget() {
        if (!window.location.hash?.startsWith('#inspection-')) return;
        const target = document.getElementById(window.location.hash.slice(1));
        if (!target) return;
        const athlete = target.closest('details');
        if (athlete) {
            if (athlete.hasAttribute('data-athlete-card')) {
                closeOtherAthletes(athlete);
            }
            athlete.open = true;
        }
        target.focus({ preventScroll: true });
        target.scrollIntoView({ block: 'start', behavior: 'instant' });
    }

    focusInspectionTarget();
    window.addEventListener('hashchange', focusInspectionTarget);

    // Inline card rejection toggles & preset reasons
    document.querySelectorAll('[data-document-review]').forEach((form) => {
        const notes = form.querySelector('[name="notes"]');
        const rejectBox = form.querySelector('[data-reject-box]');
        const toggleBtn = form.querySelector('[data-toggle-reject-box]');
        const cancelBtn = form.querySelector('[data-cancel-reject-box]');
        const verifyBtn = form.querySelector('[value="verified"]');

        if (notes) {
            notes.addEventListener('input', () => notes.setCustomValidity(''));
        }
        if (toggleBtn && rejectBox) {
            toggleBtn.addEventListener('click', () => {
                rejectBox.classList.toggle('d-none');
                if (!rejectBox.classList.contains('d-none') && notes) {
                    notes.focus();
                }
            });
        }
        if (cancelBtn && rejectBox) {
            cancelBtn.addEventListener('click', () => {
                rejectBox.classList.add('d-none');
                if (notes) notes.setCustomValidity('');
            });
        }
        form.querySelectorAll('[data-reject-preset]').forEach((presetBtn) => {
            presetBtn.addEventListener('click', () => {
                if (!notes) return;
                notes.value = presetBtn.dataset.rejectPreset || '';
                notes.setCustomValidity('');
                notes.focus();
            });
        });
        form.addEventListener('submit', (event) => {
            if (event.submitter?.value === 'rejected' && notes && !notes.value.trim()) {
                event.preventDefault();
                if (rejectBox) rejectBox.classList.remove('d-none');
                notes.setCustomValidity('Isi alasan penolakan dokumen terlebih dahulu.');
                notes.reportValidity();
                notes.focus();
            } else if (notes) {
                notes.setCustomValidity('');
            }
        });
        if (verifyBtn && notes) {
            verifyBtn.addEventListener('click', () => notes.setCustomValidity(''));
        }
    });

    // Athlete filtering, search, accordion & expand/collapse
    let activeFilter = 'all';
    const searchInput = document.getElementById('inspection-athlete-search');
    const filterButtons = [...document.querySelectorAll('[data-athlete-filter]')];
    const emptyFilterEl = document.querySelector('[data-athlete-empty-filter]');
    const visibleCountEl = document.querySelector('[data-athlete-visible-count]');

    athleteCards.forEach((card) => {
        const summary = card.querySelector('summary');
        if (!summary) return;
        summary.addEventListener('click', () => {
            if (card.open) return;
            closeOtherAthletes(card);
            requestAnimationFrame(() => {
                const rect = card.getBoundingClientRect();
                if (rect.top < 80 || rect.top > window.innerHeight - 120) {
                    card.scrollIntoView({ block: 'start', behavior: 'instant' });
                }
            });
        });
    });

    function applyAthleteFilters() {
        const query = (searchInput?.value || '').trim().toLowerCase();
        let visibleCount = 0;

        athleteCards.forEach((card) => {
            const state = card.dataset.athleteState || 'pending';
            const haystack = card.dataset.athleteSearch || '';
            const matchesFilter = activeFilter === 'all' || state === activeFilter;
            const matchesSearch = query === '' || haystack.includes(query);
            const show = matchesFilter && matchesSearch;
            card.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (emptyFilterEl) {
            emptyFilterEl.classList.toggle('d-none', athleteCards.length === 0 || visibleCount > 0);
        }
        if (visibleCountEl) {
            visibleCountEl.textContent = (activeFilter !== 'all' || query !== '')
                ? `(${visibleCount} ditampilkan)`
                : '';
        }
    }

    function setAthleteFilter(filter) {
        activeFilter = filter || 'all';
        filterButtons.forEach((btn) => {
            const isSelected = btn.dataset.athleteFilter === activeFilter;
            btn.classList.toggle('btn-primary', isSelected);
            btn.classList.toggle('btn-falcon-default', !isSelected);
        });
        applyAthleteFilters();
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', () => setAthleteFilter(btn.dataset.athleteFilter));
    });

    document.querySelectorAll('[data-athlete-filter-trigger]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            setAthleteFilter(trigger.dataset.athleteFilterTrigger);
            const rosterSection = document.getElementById('inspection-athlete-search')?.closest('.card');
            if (rosterSection) {
                rosterSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyAthleteFilters);
    }

    document.querySelector('[data-expand-all-athletes]')?.addEventListener('click', () => {
        athleteCards.forEach((card) => {
            if (!card.classList.contains('d-none')) card.open = true;
        });
    });

    document.querySelector('[data-collapse-all-athletes]')?.addEventListener('click', () => {
        athleteCards.forEach((card) => {
            card.open = false;
        });
    });

    // Dynamic KPI & revision-notes recalculation after AJAX review
    const revisionTextarea = document.querySelector('[data-revision-notes-textarea]');
    let revisionTouched = false;
    if (revisionTextarea) {
        revisionTextarea.addEventListener('input', () => {
            revisionTouched = true;
        });
    }

    function recalculateSummary() {
        const allDocItems = [...document.querySelectorAll('[data-doc-item]')];
        let totalDocs = allDocItems.length;
        let verifiedDocs = 0;
        let pendingDocs = 0;
        let rejectedDocs = 0;
        let missingDocs = 0;

        let teamTotal = 0;
        let teamVerified = 0;
        const revisionLines = [];

        allDocItems.forEach((item) => {
            const st = item.dataset.docStatus || 'pending';
            const owner = item.dataset.docOwner || '';
            const ownerLabel = item.dataset.docOwnerLabel || owner;
            const docName = item.dataset.docName || item.dataset.docCode || '';
            const noteText = (item.querySelector('[data-doc-notes-text]')?.textContent || '').trim();

            if (st === 'verified') verifiedDocs++;
            else if (st === 'rejected') rejectedDocs++;
            else if (st === 'missing') missingDocs++;
            else pendingDocs++;

            if (owner === 'team') {
                teamTotal++;
                if (st === 'verified') teamVerified++;
            }

            if (st === 'rejected') {
                revisionLines.push(`- ${ownerLabel} [${docName}]: ${noteText || 'Ditolak'}`);
            } else if (st === 'missing') {
                revisionLines.push(`- ${ownerLabel} [${docName}]: Berkas belum tersedia`);
            }
        });

        const percent = totalDocs > 0 ? Math.round((verifiedDocs / totalDocs) * 100) : 100;
        const setTxt = (sel, val) => {
            const el = document.querySelector(sel);
            if (el) el.textContent = String(val);
        };
        setTxt('[data-kpi-verified]', verifiedDocs);
        setTxt('[data-kpi-total]', totalDocs);
        setTxt('[data-kpi-percent]', `${percent}%`);
        setTxt('[data-kpi-pending]', pendingDocs);
        setTxt('[data-kpi-rejected]', rejectedDocs);
        setTxt('[data-kpi-missing]', missingDocs);

        const bar = document.querySelector('[data-kpi-progress-bar]');
        if (bar) {
            bar.style.width = `${percent}%`;
            bar.setAttribute('aria-valuenow', String(percent));
        }

        const teamBadge = document.querySelector('[data-team-docs-badge]');
        if (teamBadge) {
            teamBadge.textContent = `${teamVerified}/${teamTotal} Terverifikasi`;
            const teamAllDone = teamTotal > 0 && teamVerified === teamTotal;
            teamBadge.classList.toggle('badge-subtle-success', teamAllDone);
            teamBadge.classList.toggle('badge-subtle-secondary', !teamAllDone);
        }

        let athComplete = 0;
        let athPending = 0;
        let athIssues = 0;

        athleteCards.forEach((card) => {
            const items = [...card.querySelectorAll('[data-doc-item]')];
            let v = 0;
            let p = 0;
            let r = 0;
            let m = 0;
            items.forEach((it) => {
                const st = it.dataset.docStatus || 'pending';
                if (st === 'verified') v++;
                else if (st === 'rejected') r++;
                else if (st === 'missing') m++;
                else p++;
            });

            const state = (r > 0 || m > 0) ? 'issues' : (p > 0 ? 'pending' : 'complete');
            card.dataset.athleteState = state;
            card.dataset.athletePriority = String(getAthletePriority(r, p, m));
            if (state === 'issues') athIssues++;
            else if (state === 'pending') athPending++;
            else athComplete++;

            const pill = card.querySelector('[data-athlete-status-badge]');
            if (pill) {
                pill.classList.remove('badge-subtle-success', 'badge-subtle-warning', 'badge-subtle-danger');
                if (state === 'issues') {
                    pill.classList.add('badge-subtle-danger');
                    pill.textContent = r > 0 ? `${r} Ditolak · ${v}/${items.length}` : `${m} Kurang · ${v}/${items.length}`;
                } else if (state === 'pending') {
                    pill.classList.add('badge-subtle-warning');
                    pill.textContent = `${v}/${items.length} Terverifikasi`;
                } else {
                    pill.classList.add('badge-subtle-success');
                    pill.textContent = items.length === 0 ? 'Tidak ada syarat berkas' : `${v}/${items.length} Lengkap`;
                }
            }
        });

        setTxt('[data-filter-count="all"]', athleteCards.length);
        setTxt('[data-filter-count="pending"]', athPending);
        setTxt('[data-filter-count="issues"]', athIssues);
        setTxt('[data-filter-count="complete"]', athComplete);

        if (revisionTextarea && !revisionTouched) {
            revisionTextarea.value = revisionLines.join('\n');
        }

        sortDocumentGrids();
        sortAthleteCards();
        applyAthleteFilters();
    }

    function applyDocumentUpdateToCard(previewTrigger, updatedDoc) {
        if (!previewTrigger || !updatedDoc) return;
        const status = updatedDoc.status || 'pending';
        const notes = updatedDoc.notes || '';
        const version = updatedDoc.version || '';
        const meta = getStatusMeta(status);

        previewTrigger.dataset.documentStatus = status;
        previewTrigger.dataset.documentNotes = notes;
        if (version) previewTrigger.dataset.documentVersion = version;

        const card = previewTrigger.closest('[data-doc-item]');
        if (!card) return;
        card.dataset.docStatus = status;
        card.classList.remove('border-success', 'border-danger', 'border-warning', 'border-secondary');
        card.classList.add(`border-${meta.color}`);
        card.classList.toggle('opacity-75', status === 'verified');

        const badge = card.querySelector('[data-doc-status-badge]');
        if (badge) {
            badge.classList.remove('badge-subtle-success', 'badge-subtle-danger', 'badge-subtle-warning', 'badge-subtle-secondary');
            badge.classList.add(`badge-subtle-${meta.color}`);
            badge.textContent = meta.label;
        }

        const notesBox = card.querySelector('[data-doc-notes-display]');
        const notesText = card.querySelector('[data-doc-notes-text]');
        if (notesBox && notesText) {
            notesText.textContent = notes;
            notesBox.classList.toggle('d-none', !notes);
        }

        const form = card.querySelector('[data-document-review]');
        if (form) {
            const versionInput = form.querySelector('input[name="version"]');
            if (versionInput && version) versionInput.value = version;
            const verifyBtn = form.querySelector('[data-quick-verify-btn]');
            if (verifyBtn) {
                verifyBtn.classList.toggle('btn-outline-success', status === 'verified');
                verifyBtn.classList.toggle('btn-success', status !== 'verified');
            }
            const formNotes = form.querySelector('textarea[name="notes"]');
            if (formNotes && status === 'verified') formNotes.value = '';
            const rejectBox = form.querySelector('[data-reject-box]');
            if (rejectBox && status === 'verified') rejectBox.classList.add('d-none');
        }

        const ownerId = card.dataset.docOwner;
        const code = card.dataset.docCode;
        if (ownerId && code && version) {
            const bulkInput = document.querySelector(`input[data-verify-all-version="${CSS.escape(`${ownerId}:${code}`)}"]`);
            if (bulkInput) bulkInput.value = version;
        }

        recalculateSummary();
    }

    // Split-pane document preview & instant AJAX review modal
    const modal = document.getElementById('inspection-document-modal');
    if (!modal) return;

    const select = modal.querySelector('#inspection-document-select');
    const frame = modal.querySelector('[data-preview-frame]');
    const previous = modal.querySelector('[data-preview-previous]');
    const next = modal.querySelector('[data-preview-next]');
    const previewPane = modal.querySelector('[data-preview-pane]');
    const reviewPane = modal.querySelector('[data-modal-review-pane]');
    const modalDocName = modal.querySelector('[data-modal-doc-name]');
    const modalStatusBadge = modal.querySelector('[data-modal-status-badge]');
    const modalCurrentNotes = modal.querySelector('[data-modal-current-notes]');
    const modalFeedback = modal.querySelector('[data-modal-feedback]');
    const modalVerifyBtn = modal.querySelector('[data-modal-verify-btn]');
    const modalRejectBtn = modal.querySelector('[data-modal-reject-btn]');
    const modalRejectNotes = modal.querySelector('[data-modal-reject-notes]');
    const modalAutoAdvance = modal.querySelector('[data-modal-auto-advance]');
    const modalDocList = modal.querySelector('[data-modal-doc-list]');
    const subtitleEl = modal.querySelector('[data-preview-doc-subtitle]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    let documents = [];
    let index = 0;
    let isSubmitting = false;

    function showFeedback(text, kind = 'success') {
        if (!modalFeedback) return;
        if (!text) {
            modalFeedback.classList.add('d-none');
            modalFeedback.textContent = '';
            return;
        }
        modalFeedback.className = `alert alert-${kind} py-2 px-2 fs-11 mb-2`;
        modalFeedback.textContent = text;
        modalFeedback.classList.remove('d-none');
    }

    function renderModalDocList() {
        if (!modalDocList) return;
        modalDocList.replaceChildren(...documents.map((entry, idx) => {
            const st = entry.dataset.documentStatus || 'pending';
            const meta = getStatusMeta(st);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = `list-group-item list-group-item-action py-1 px-2 d-flex justify-content-between align-items-center gap-2 ${idx === index ? 'active' : ''}`;
            const label = document.createElement('span');
            label.className = 'text-truncate';
            label.textContent = entry.dataset.documentName || `Dokumen ${idx + 1}`;
            const badge = document.createElement('span');
            badge.className = `badge rounded-pill ${idx === index ? 'bg-white text-dark' : `badge-subtle-${meta.color}`} fs-11`;
            badge.textContent = st === 'verified' ? 'Sah' : (st === 'rejected' ? 'Tolak' : 'Cek');
            btn.append(label, badge);
            btn.addEventListener('click', () => showDocument(idx));
            return btn;
        }));
    }

    function syncModalReviewPane(entry) {
        if (!reviewPane || !previewPane) return;
        const canReviewThis = Boolean(entry?.dataset.reviewUrl);
        reviewPane.classList.toggle('d-none', !canReviewThis);
        previewPane.classList.toggle('col-lg-8', canReviewThis);
        previewPane.classList.toggle('col-12', !canReviewThis);
        if (!canReviewThis) return;

        const st = entry.dataset.documentStatus || 'pending';
        const meta = getStatusMeta(st);
        const notes = entry.dataset.documentNotes || '';

        if (modalDocName) modalDocName.textContent = entry.dataset.documentName || '-';
        if (modalStatusBadge) {
            modalStatusBadge.className = `badge rounded-pill badge-subtle-${meta.color}`;
            modalStatusBadge.textContent = meta.label;
        }
        if (modalCurrentNotes) {
            modalCurrentNotes.textContent = notes ? `Catatan saat ini: ${notes}` : '';
            modalCurrentNotes.classList.toggle('d-none', !notes);
        }
        if (modalRejectNotes) {
            modalRejectNotes.value = st === 'rejected' ? notes : '';
        }
        if (modalVerifyBtn) {
            modalVerifyBtn.classList.toggle('btn-outline-success', st === 'verified');
            modalVerifyBtn.classList.toggle('btn-success', st !== 'verified');
        }
        renderModalDocList();
    }

    function showDocument(value, keepFeedback = false) {
        index = Math.max(0, Math.min(documents.length - 1, Number(value)));
        const entry = documents[index];
        if (!entry) return;
        const url = new URL(entry.dataset.downloadUrl, window.location.href);
        if (url.origin !== window.location.origin) return;

        if (!keepFeedback) showFeedback('');
        modal.querySelector('[data-preview-download]').href = url.href;
        url.searchParams.set('preview', '1');
        frame.src = url.href;
        frame.title = `Pratinjau ${entry.dataset.documentName}`;
        modal.querySelector('[data-preview-open]').href = url.href;
        modal.querySelector('[data-preview-count]').textContent = `${index + 1} / ${documents.length}`;
        if (subtitleEl) subtitleEl.textContent = entry.dataset.documentName || '';
        select.value = String(index);
        previous.disabled = index === 0;
        next.disabled = index === documents.length - 1;
        syncModalReviewPane(entry);
    }

    async function submitModalReview(status) {
        if (isSubmitting) return;
        const entry = documents[index];
        if (!entry || !entry.dataset.reviewUrl) return;

        const notes = (modalRejectNotes?.value || '').trim();
        if (status === 'rejected' && !notes) {
            showFeedback('Isi alasan penolakan dokumen terlebih dahulu.', 'danger');
            modalRejectNotes?.focus();
            return;
        }

        isSubmitting = true;
        if (modalVerifyBtn) modalVerifyBtn.disabled = true;
        if (modalRejectBtn) modalRejectBtn.disabled = true;
        showFeedback('');

        try {
            const response = await fetch(entry.dataset.reviewUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    status,
                    version: entry.dataset.documentVersion || '',
                    notes: status === 'rejected' ? notes : (notes || null),
                }),
            });

            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                const firstErr = data?.errors ? Object.values(data.errors).flat()[0] : null;
                showFeedback(firstErr || data?.message || 'Gagal menyimpan keputusan dokumen. Muat ulang halaman dan coba lagi.', 'danger');
                return;
            }

            applyDocumentUpdateToCard(entry, data.document);
            syncModalReviewPane(entry);

            const actionText = status === 'verified' ? 'Dokumen diverifikasi.' : 'Dokumen ditolak.';
            showFeedback(actionText, 'success');

            if (modalAutoAdvance?.checked && documents.length > 1) {
                const nextPendingIdx = documents.findIndex((d, i) => i > index && (d.dataset.documentStatus || 'pending') === 'pending');
                const targetIdx = nextPendingIdx !== -1 ? nextPendingIdx : (index < documents.length - 1 ? index + 1 : -1);
                if (targetIdx !== -1) {
                    setTimeout(() => {
                        if (modal.classList.contains('show')) {
                            showDocument(targetIdx, true);
                        }
                    }, 220);
                }
            }
        } catch {
            showFeedback('Terjadi gangguan jaringan saat menyimpan keputusan dokumen.', 'danger');
        } finally {
            isSubmitting = false;
            if (modalVerifyBtn) modalVerifyBtn.disabled = false;
            if (modalRejectBtn) modalRejectBtn.disabled = false;
        }
    }

    modal.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        const group = trigger?.closest('[data-inspection-documents]');
        documents = group ? [...group.querySelectorAll('[data-document-preview]')] : [];
        if (!documents.length) {
            event.preventDefault();
            return;
        }
        modal.querySelector('#inspection-document-title').textContent = `Dokumen ${group.dataset.documentOwner}`;
        select.replaceChildren(...documents.map((entry, idx) => {
            const option = document.createElement('option');
            option.value = String(idx);
            option.textContent = entry.dataset.documentName;
            return option;
        }));
        showDocument(Math.max(0, documents.indexOf(trigger)));
    });

    select.addEventListener('change', () => showDocument(select.value));
    previous.addEventListener('click', () => showDocument(index - 1));
    next.addEventListener('click', () => showDocument(index + 1));

    modalVerifyBtn?.addEventListener('click', () => submitModalReview('verified'));
    modalRejectBtn?.addEventListener('click', () => submitModalReview('rejected'));

    modal.querySelectorAll('[data-modal-preset]').forEach((presetBtn) => {
        presetBtn.addEventListener('click', () => {
            if (!modalRejectNotes) return;
            modalRejectNotes.value = presetBtn.dataset.modalPreset || '';
            modalRejectNotes.focus();
        });
    });

    document.addEventListener('keydown', (event) => {
        if (!modal.classList.contains('show')) return;
        const tag = document.activeElement?.tagName;
        if (tag === 'TEXTAREA' || tag === 'INPUT' || tag === 'SELECT') return;
        if (event.key === 'ArrowLeft' && !previous.disabled) {
            event.preventDefault();
            showDocument(index - 1);
        } else if (event.key === 'ArrowRight' && !next.disabled) {
            event.preventDefault();
            showDocument(index + 1);
        }
    });

    modal.addEventListener('hidden.bs.modal', () => {
        frame.removeAttribute('src');
        select.replaceChildren();
        modalDocList?.replaceChildren();
        showFeedback('');
        modal.querySelector('[data-preview-download]').removeAttribute('href');
        modal.querySelector('[data-preview-open]').removeAttribute('href');
        documents = [];
    });
})();
