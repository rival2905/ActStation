<template>
  <div class="scheduler-app" :aria-busy="busy">
    <!-- Top Control Card + KPI Strip + Tab Nav -->
    <div class="card shadow-sm border mb-3 d-print-none">
      <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
          <div class="t-choice d-flex gap-2 flex-wrap align-items-center">
            <label for="t-category" class="fs-10 fw-bold text-800 mb-0">Kategori</label>
            <select id="t-category" class="form-select form-select-sm w-auto" :value="state.selectedCategoryId" :disabled="busy" @change="choose(Number($event.target.value))">
              <option v-if="!state.categories.length" disabled>Belum ada kategori</option>
              <option v-for="cat in state.categories" :key="cat.id" :value="cat.id">
                {{ cat.name }}{{ gender[cat.gender] && !/putra|putri|campuran/i.test(cat.name) ? ' · ' + gender[cat.gender] : '' }}
              </option>
            </select>
            <button type="button" class="btn btn-sm btn-falcon-default" title="Perbarui data" aria-label="Perbarui data" :disabled="busy" @click="reload">
              <span class="fas fa-sync-alt" :class="{ 'fa-spin': state.loading }" aria-hidden="true"></span>
            </button>
          </div>

          <div class="d-flex gap-2 flex-wrap">
            <button type="button" class="btn btn-sm btn-falcon-default position-relative" @click="openSettings" :disabled="busy">
              <span class="fas fa-cog me-1" aria-hidden="true"></span>Lapangan &amp; waktu
              <span v-if="!state.courts.length" class="badge rounded-pill bg-warning text-dark ms-1 fs-11">!</span>
            </button>
            <button type="button" class="btn btn-sm btn-primary" :disabled="busy || !activeCategory" @click="openConfig">
              <span class="fas fa-plus me-1" aria-hidden="true"></span>Atur babak
            </button>
          </div>
        </div>

        <!-- KPI Strip -->
        <div v-if="activeCategory" class="row g-2 mt-2">
          <div class="col-6 col-lg-3">
            <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body-tertiary" :class="{ 'border-primary': tab === 'teams' }" @click="tab = 'teams'">
              <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar avatar-l bg-subtle-primary rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-users text-primary fs-9" aria-hidden="true"></span>
                  </div>
                  <div class="min-w-0">
                    <div class="fs-11 text-600 text-truncate">Tim Tersedia</div>
                    <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ eligible.length }}</div>
                  </div>
                </div>
              </div>
            </button>
          </div>
          <div class="col-6 col-lg-3">
            <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body-tertiary" :class="{ 'border-primary': tab === 'schedule' && filter === 'all' }" @click="showSchedule('all')">
              <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar avatar-l bg-subtle-info rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-basketball-ball text-info fs-9" aria-hidden="true"></span>
                  </div>
                  <div class="min-w-0">
                    <div class="fs-11 text-600 text-truncate">Total Pertandingan</div>
                    <div class="fs-6 fw-bold text-900 lh-1 mt-1">{{ playable.length }}</div>
                  </div>
                </div>
              </div>
            </button>
          </div>
          <div class="col-6 col-lg-3">
            <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body-tertiary" :class="{ 'border-warning': tab === 'schedule' && filter === 'pending' }" @click="showSchedule('pending')">
              <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar avatar-l bg-subtle-warning rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-clock text-warning fs-9" aria-hidden="true"></span>
                  </div>
                  <div class="min-w-0">
                    <div class="fs-11 text-600 text-truncate">Belum Terjadwal</div>
                    <div class="fs-6 fw-bold lh-1 mt-1" :class="pending ? 'text-warning' : 'text-900'">{{ pending }}</div>
                  </div>
                </div>
              </div>
            </button>
          </div>
          <div class="col-6 col-lg-3">
            <button type="button" class="card h-100 w-100 text-start border btn-reveal-trigger bg-body-tertiary" :class="{ 'border-success': tab === 'schedule' && filter === 'finished' }" @click="showSchedule('finished')">
              <div class="card-body py-2 px-3">
                <div class="d-flex align-items-center gap-2">
                  <div class="avatar avatar-l bg-subtle-success rounded d-flex align-items-center justify-content-center flex-shrink-0">
                    <span class="fas fa-check-circle text-success fs-9" aria-hidden="true"></span>
                  </div>
                  <div class="min-w-0">
                    <div class="fs-11 text-600 text-truncate">Selesai</div>
                    <div class="fs-6 fw-bold text-success lh-1 mt-1">{{ finished }}</div>
                  </div>
                </div>
              </div>
            </button>
          </div>
        </div>

        <!-- Progress bar -->
        <div v-if="playable.length" class="mt-2">
          <div class="d-flex justify-content-between fs-11 text-600 mb-1">
            <span>Progres Pertandingan</span>
            <span class="fw-bold text-900">{{ Math.round((finished / playable.length) * 100) }}%</span>
          </div>
          <div class="progress" style="height: 5px;" role="progressbar" :aria-valuenow="finished" :aria-valuemax="playable.length" aria-label="Pertandingan selesai">
            <div class="progress-bar bg-success" :style="{ width: (finished / playable.length) * 100 + '%' }"></div>
          </div>
        </div>

        <!-- Feedback Alert -->
        <div v-if="state.error || state.successMessage" :class="['alert mt-3 mb-0 py-2 px-3 fs-10 d-flex align-items-center justify-content-between gap-2', state.error ? 'alert-danger' : 'alert-success']" role="alert">
          <span>{{ state.error || state.successMessage }}</span>
          <button type="button" class="btn-close flex-shrink-0" aria-label="Tutup" @click="clearMessages"></button>
        </div>

        <!-- Navigation Tabs -->
        <nav class="t-navigation nav nav-pills mt-3 gap-1" aria-label="Tampilan turnamen" v-if="activeCategory">
          <button
            v-for="(label, key) in tabs"
            :key="key"
            type="button"
            class="nav-link d-inline-flex align-items-center gap-1"
            :class="{ active: tab === key }"
            :aria-pressed="tab === key"
            @click="tab = key"
          >
            <span>{{ label }}</span>
            <span class="badge rounded-pill fs-11" :class="tab === key ? 'bg-white text-primary' : 'badge-subtle-secondary'">{{ tabCount(key) }}</span>
          </button>
        </nav>
      </div>
    </div>

    <div v-if="state.loading" class="card card-body text-center py-5 text-600" role="status">
      <div class="spinner-border spinner-border-sm text-primary mx-auto mb-2" role="status" aria-hidden="true"></div>
      Memuat data turnamen…
    </div>
    <div v-else-if="!activeCategory" class="card card-body text-center py-5 text-600">
      Buka menu Kategori untuk menambahkan kategori kompetisi terlebih dahulu.
    </div>

    <template v-else>
      <!-- Context Subheader + Tab Actions -->
      <div class="card mb-3 border bg-body-tertiary d-print-none">
        <div class="card-body py-2 px-3 d-flex align-items-center justify-content-between gap-2 flex-wrap">
          <div class="min-w-0">
            <h2 class="fs-9 fw-bold mb-0 text-900">{{ tabs[tab] }} · {{ activeCategory.name }}</h2>
            <div class="fs-11 text-600 d-flex flex-wrap align-items-center gap-2 mt-1">
              <span>
                <span class="fas fa-map-marker-alt me-1" aria-hidden="true"></span>
                {{ state.courts.length }} lapangan aktif
              </span>
              <span>&middot;</span>
              <span>
                <span class="fas fa-clock me-1" aria-hidden="true"></span>
                {{ (state.settings.start_time || '08:00').slice(0, 5) }}–{{ (state.settings.end_time_daily || '21:00').slice(0, 5) }} WIB
              </span>
              <span>&middot;</span>
              <span>Jeda {{ state.settings.break_between_games ?? 0 }} menit</span>
              <button v-if="!state.courts.length" type="button" class="btn btn-link btn-sm p-0 fs-11 text-warning fw-semi-bold" @click="openSettings">
                Atur lapangan sekarang
              </button>
            </div>
          </div>

          <div class="d-flex flex-wrap gap-2">
            <button v-if="tab === 'schedule'" type="button" class="btn btn-sm btn-outline-primary" @click="confirmRecalculateSchedule" :disabled="busy || !state.courts.length || !state.games.some(movable)">
              <span class="fas fa-magic me-1" aria-hidden="true"></span>Susun ulang jadwal
            </button>
            <button v-if="tab === 'bracket' && bracketNodes.length" type="button" class="btn btn-sm btn-primary" :disabled="busy || knockoutLocked" @click="openSeed">
              <span class="fas fa-users-cog me-1" aria-hidden="true"></span>Tempatkan tim
            </button>
            <a v-if="tab === 'pools' && pools.length" :href="apiBase + '/export/standings-csv?phase_id=' + poolPhase.id" class="btn btn-sm btn-falcon-default" download>
              <span class="fas fa-download me-1" aria-hidden="true"></span>Unduh klasemen
            </a>
            <button v-if="state.games.length" type="button" class="btn btn-sm btn-falcon-default" @click="printView">
              <span class="fas fa-print me-1" aria-hidden="true"></span>Cetak
            </button>
          </div>
        </div>
      </div>

      <!-- Bracket Capacity Mismatch Banner -->
      <div v-if="tab === 'bracket' && (bracketOversized || bracketUndersized) && !knockoutLocked" class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3 fs-10 d-print-none" role="alert">
        <div v-if="bracketOversized">
          <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
          Struktur bagan saat ini <strong>{{ bracketCapacity }} slot</strong> (membutuhkan minimal <strong>{{ Math.floor(bracketCapacity / 2) + 1 }}</strong> tim untuk ditempatkan), sedangkan tim tersedia berjumlah <strong>{{ eligible.length }}</strong>. Sesuaikan bagan ke <strong>{{ recommendedKnockoutSize }} tim</strong> agar semua tim dapat ditempatkan.
        </div>
        <div v-else>
          <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
          Kapasitas bagan saat ini hanya menampung <strong>{{ bracketCapacity }} tim</strong>, sedangkan kategori ini memiliki <strong>{{ eligible.length }} tim</strong> siap bertanding. Perbesar bagan ke <strong>{{ recommendedKnockoutSize }} tim</strong>.
        </div>
        <button type="button" class="btn btn-xs btn-warning text-dark fw-bold flex-shrink-0" :disabled="busy" @click="resizeKnockoutBracket">
          Sesuaikan ke {{ recommendedKnockoutSize }} tim
        </button>
      </div>

      <StandingsStrip v-if="tab === 'pools' || tab === 'bracket'" :pools="pools" :final-node="finalNode" :third-place-node="thirdPlaceNode" />

      <!-- Tab: Peserta -->
      <div v-if="tab === 'teams'" class="card shadow-sm border">
        <div class="card-header bg-body-tertiary py-2 px-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
          <div class="fs-10 fw-bold text-900">
            Daftar Tim Kategori ({{ eligible.length }} siap masuk bagan / {{ state.participants.length }} total)
          </div>
          <div class="input-group input-group-sm" style="max-width: 15rem;">
            <span class="input-group-text bg-body text-600"><span class="fas fa-search fs-11" aria-hidden="true"></span></span>
            <input v-model.trim="teamQuery" type="search" class="form-control shadow-none" placeholder="Cari nama tim..." aria-label="Cari tim">
          </div>
        </div>
        <div class="card-body p-0">
          <div v-if="!state.participants.length" class="p-4 text-center text-600 fs-10">
            Belum ada tim. Periksa pendaftaran peserta untuk kategori ini.
          </div>
          <div v-else class="table-responsive">
            <table class="table table-sm table-hover align-middle fs-10 mb-0">
              <thead class="bg-200 text-800">
                <tr>
                  <th class="ps-3" style="width: 44px;">#</th>
                  <th>Nama Tim</th>
                  <th>Status Pendaftaran</th>
                  <th class="text-end pe-3">Kelayakan Bagan</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="(p, idx) in filteredParticipants" :key="p.id">
                  <td class="ps-3 text-600 fw-semi-bold">{{ idx + 1 }}</td>
                  <td class="fw-bold text-900 text-break">{{ p.team_name }}</td>
                  <td>
                    <span class="badge rounded-pill" :class="participantStatusBadge(p.status)">{{ statuses[p.status] || p.status }}</span>
                  </td>
                  <td class="text-end pe-3">
                    <span v-if="eligible.includes(p)" class="badge rounded-pill badge-subtle-success">
                      <span class="fas fa-check me-1" aria-hidden="true"></span>Siap masuk bagan
                    </span>
                    <span v-else class="badge rounded-pill badge-subtle-secondary">Belum memenuhi syarat</span>
                  </td>
                </tr>
                <tr v-if="!filteredParticipants.length">
                  <td colspan="4" class="text-center py-4 text-600">Tidak ada tim yang cocok dengan pencarian.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <BracketCanvas v-else-if="tab === 'bracket' && bracketNodes.length" :nodes="bracketNodes" :phase="knockoutPhase" @open-score="openScore" @edit-game="editGame" />

      <PoolStage
        v-else-if="tab === 'pools' && pools.length"
        :phase="poolPhase"
        :games="state.games"
        @open-score="openScore"
        @edit-game="editGame"
        @swap-seeds="({ poolId, teamIdA, teamIdB }) => swapSeeds(poolId, teamIdA, teamIdB)"
        @reset-phase="confirmPhaseReset"
      />

      <ScheduleBoard
        v-else-if="tab === 'schedule'"
        v-model:filter="filter"
        :games="state.games"
        :courts="state.courts"
        :phases="state.phases"
        :settings="state.settings"
        :breaks="state.breaks"
        :event="state.event"
        :busy="busy"
        :venues-url="venuesUrl"
        @edit="editGame"
        @quick-schedule="quickScheduleGame"
        @score="openScore"
        @settings="openSettings"
        @recalculate="confirmRecalculateSchedule"
      />

      <div v-else class="card card-body text-center py-5 border">
        <div class="text-primary fs-4 mb-2"><span class="fas fa-sitemap" aria-hidden="true"></span></div>
        <h3 class="fs-8 fw-bold mb-1">{{ tab === 'bracket' ? 'Belum ada bagan gugur' : 'Belum ada pembagian grup' }}</h3>
        <p class="fs-10 text-600 mb-3">{{ eligible.length }} tim tersedia di kategori ini. Atur babak untuk menyusun pertandingan.</p>
        <div>
          <button type="button" class="btn btn-sm btn-primary" @click="openConfig">
            <span class="fas fa-plus me-1" aria-hidden="true"></span>Atur babak
          </button>
        </div>
      </div>

      <div v-if="state.phases.length" class="mt-3 d-flex flex-wrap justify-content-between align-items-center gap-2 d-print-none">
        <small class="text-600">{{ protectedResults ? 'Hasil atau laga berjalan mengunci penghapusan bagan.' : 'Penghapusan hanya berlaku untuk kategori terpilih.' }}</small>
        <button type="button" class="btn btn-sm btn-outline-danger" @click="confirmReset" :disabled="busy || protectedResults || !state.games.length">
          <span class="fas fa-trash-alt me-1" aria-hidden="true"></span>Hapus bagan kategori
        </button>
      </div>
    </template>

    <ConfigPanel v-if="modal === 'config'" :loading="busy" :error="state.error" :total-participants="eligible.length" :initial-type="tab === 'bracket' ? 'knockout' : 'pool'" @close="close" @submit="configure" />
    <ScoreInput v-if="modal === 'score'" :show="true" :game="game" :error="state.error" :loading="busy" :is-knockout="game.tournament_phase_id !== poolPhase?.id" @close="close" @submit="saveScore" />

    <!-- Unified Falcon Dialog for Atur Jadwal / Tempatkan Tim / Lapangan & Waktu -->
    <dialog ref="dialog" class="t-dialog p-0 overflow-hidden" aria-label="Pengaturan turnamen" @cancel="busy ? $event.preventDefault() : close()">
      <form @submit.prevent="submitDialog" class="d-flex flex-column" style="max-height: 90dvh;">
        <header class="px-3 py-2 px-sm-4 py-sm-3 bg-body-tertiary border-bottom d-flex justify-content-between align-items-center gap-2">
          <div class="d-flex align-items-center gap-2 min-w-0">
            <div class="bg-primary-subtle text-primary rounded d-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
              <span :class="dialogIcon" aria-hidden="true"></span>
            </div>
            <div class="min-w-0">
              <h2 class="h6 mb-0 fw-bold text-900">{{ dialogTitle }}</h2>
              <div class="fs-11 text-600 text-truncate">{{ dialogSubtitle }}</div>
            </div>
          </div>
          <button class="btn-close flex-shrink-0" type="button" aria-label="Tutup" @click="close" :disabled="busy"></button>
        </header>

        <div class="t-dialog-body p-3 p-sm-4 overflow-y-auto flex-grow-1">
          <!-- Modal: Atur Jadwal Pertandingan -->
          <div v-if="modal === 'game'">
            <div v-if="slotPickMode" class="mb-3">
              <label class="form-label fs-10 fw-semi-bold" for="t-slot-game">Pilih Pertandingan untuk Slot Ini</label>
              <select id="t-slot-game" class="form-select form-select-sm" v-model="slotGameId" @change="onSlotGameChange">
                <option v-for="ug in unscheduledMovable" :key="ug.id" :value="ug.id">
                  {{ ug.match_label || 'Laga #' + ug.id }} · {{ teamName(ug, 'a') }} vs {{ teamName(ug, 'b') }}
                </option>
              </select>
            </div>

            <div class="border rounded p-3 bg-body-tertiary mb-3">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                <span class="badge badge-subtle-primary fs-11">{{ game.match_label || 'Laga #' + game.id }}</span>
                <span class="badge badge-subtle-secondary fs-11">{{ gameDuration(game, state.phases, state.settings) }} menit</span>
              </div>
              <div class="fw-bold fs-9 text-900">{{ teamName(game, 'a') }} <span class="text-600 fw-normal">vs</span> {{ teamName(game, 'b') }}</div>
            </div>

            <div class="mb-3">
              <label class="form-label fs-10 fw-semi-bold" for="t-court">Lapangan</label>
              <select class="form-select form-select-sm" id="t-court" v-model="courtId">
                <option :value="null">Belum ditentukan</option>
                <option v-for="c in state.courts" :key="c.id" :value="c.id">{{ c.name }}</option>
              </select>
              <div v-if="!state.courts.length" class="form-text fs-11 text-warning">
                Belum ada lapangan aktif.
                <button type="button" class="btn btn-link btn-sm p-0 fs-11" @click="openSettings">Atur lapangan event</button>
              </div>
            </div>

            <!-- Quick Day Pills & Smart Slot Picker -->
            <div v-if="pickerDays.length" class="mb-3">
              <label class="form-label fs-10 fw-semi-bold mb-1">Pilih Hari &amp; Slot Cepat (WIB)</label>
              <div class="d-flex flex-wrap gap-1 mb-2">
                <button
                  v-for="(d, idx) in pickerDays"
                  :key="d"
                  type="button"
                  class="btn btn-xs"
                  :class="pickerDate === d ? 'btn-primary' : 'btn-falcon-default'"
                  @click="selectPickerDay(d)"
                >
                  Hari {{ idx + 1 }} · {{ formatDayLabel(d) }}
                </button>
              </div>

              <div v-if="pickerSlots.length" class="d-flex flex-wrap gap-1">
                <button
                  v-for="slot in pickerSlots"
                  :key="slot.type + '-' + slot.start"
                  type="button"
                  class="btn btn-xs"
                  :class="slot.selected ? 'btn-primary' : (slot.disabled ? 'btn-falcon-default opacity-50' : 'btn-falcon-default')"
                  :disabled="slot.disabled"
                  :title="slot.occupiedLabel ? `${slot.start}–${slot.end} (${slot.occupiedLabel})` : `${slot.start}–${slot.end} WIB`"
                  @click="selectPickerSlot(slot)"
                >
                  <span>{{ slot.start }}</span>
                  <span v-if="slot.occupiedLabel" class="ms-1 fs-11">({{ slot.occupiedLabel }})</span>
                </button>
              </div>
            </div>

            <div class="mb-2">
              <div class="d-flex justify-content-between align-items-center">
                <label class="form-label fs-10 fw-semi-bold mb-1" for="t-time">Tanggal dan Waktu Kustom (WIB)</label>
                <div class="d-flex gap-2">
                  <button v-if="gameTime" type="button" class="btn btn-link btn-sm p-0 fs-11 text-600" @click="gameTime = ''">Kosongkan waktu</button>
                  <button v-if="gameTime || courtId" type="button" class="btn btn-link btn-sm p-0 fs-11 text-danger" @click="courtId = null; gameTime = ''">Reset slot</button>
                </div>
              </div>
              <input id="t-time" type="datetime-local" class="form-control form-control-sm" v-model="gameTime">
            </div>
          </div>

          <!-- Modal: Tempatkan Tim (Seeding) -->
          <div v-if="modal === 'seed'">
            <div v-if="eligible.length <= Math.floor(bracketCapacity / 2)" class="alert alert-warning py-2 px-3 mb-3 fs-10">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div>
                  <span class="fas fa-exclamation-triangle me-1" aria-hidden="true"></span>
                  Bagan ini berkapasitas <strong>{{ bracketCapacity }} slot</strong> sehingga wajib terisi minimal <strong>{{ minSeedCount }}</strong> tim. Tim tersedia saat ini hanya <strong>{{ eligible.length }}</strong>.
                </div>
                <button v-if="eligible.length >= 2 && !knockoutLocked" type="button" class="btn btn-xs btn-warning text-dark fw-bold" @click="resizeFromSeedModal">
                  Ubah ke {{ recommendedKnockoutSize }} tim
                </button>
              </div>
            </div>

            <div class="border rounded p-2 px-3 bg-body-tertiary mb-3">
              <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <span class="fs-11 fw-semi-bold text-800">Jumlah Slot Tim:</span>
                  <div class="btn-group btn-group-sm" role="group" aria-label="Atur jumlah tim bagan">
                    <button type="button" class="btn btn-falcon-default px-2" :disabled="seeds.length <= minSeedCount" @click="removeSeedSlot" title="Kurangi 1 tim" aria-label="Kurangi jumlah tim">
                      <span class="fas fa-minus" aria-hidden="true"></span>
                    </button>
                    <span class="btn btn-falcon-default disabled fw-bold fs-11 px-2 text-900">{{ seeds.length }} tim</span>
                    <button type="button" class="btn btn-falcon-default px-2" :disabled="seeds.length >= maxSeedCount" @click="addSeedSlot" title="Tambah 1 tim" aria-label="Tambah jumlah tim">
                      <span class="fas fa-plus" aria-hidden="true"></span>
                    </button>
                  </div>
                </div>
                <div class="d-flex flex-wrap gap-1">
                  <button type="button" class="btn btn-xs btn-falcon-primary" :disabled="!eligible.length" @click="autoFillSeeds">
                    <span class="fas fa-magic me-1" aria-hidden="true"></span>Isi otomatis
                  </button>
                  <button type="button" class="btn btn-xs btn-falcon-default" :disabled="eligible.length < 2" @click="shuffleSeeds">
                    <span class="fas fa-random me-1" aria-hidden="true"></span>Acak undian
                  </button>
                  <button type="button" class="btn btn-xs btn-falcon-default text-danger" @click="clearSeeds">
                    Kosongkan
                  </button>
                </div>
              </div>
              <div class="fs-11 text-700">
                <template v-if="activeSeedByes > 0">
                  <strong>{{ activeSeedByes }} unggulan teratas (#1–#{{ activeSeedByes }})</strong> langsung lolos ke babak berikutnya (<strong>BYE</strong>). Rentang: {{ minSeedCount }}–{{ maxSeedCount }} tim (boleh ganjil).
                </template>
                <template v-else>
                  Semua <strong>{{ seeds.length }} tim</strong> bertanding sejak babak pertama tanpa BYE.
                </template>
              </div>
            </div>

            <div class="row g-2">
              <div v-for="(_, i) in seeds" :key="i" class="col-12 col-sm-6">
                <div
                  class="d-flex gap-2 align-items-center border rounded p-2"
                  :class="i < activeSeedByes ? 'bg-info-subtle border-info-subtle' : 'bg-body'"
                >
                  <label :for="'seed-' + i" class="badge mb-0 flex-shrink-0" :class="seeds[i] ? 'bg-200 text-900' : 'badge-subtle-secondary'" style="min-width: 34px;">#{{ i + 1 }}</label>
                  <select class="form-select form-select-sm border-0 bg-transparent shadow-none" :id="'seed-' + i" v-model="seeds[i]">
                    <option :value="null">— Pilih tim —</option>
                    <option v-for="p in eligible" :key="p.id" :value="p.id" :disabled="seeds.includes(p.id) && seeds[i] !== p.id">{{ p.team_name }}</option>
                  </select>
                  <span v-if="i < activeSeedByes" class="badge badge-subtle-info fs-11 flex-shrink-0">Unggulan BYE</span>
                </div>
              </div>
            </div>
          </div>

          <!-- Modal: Lapangan & Waktu Event -->
          <div v-if="modal === 'settings'">
            <div class="alert alert-subtle-info py-2 px-3 mb-3 fs-10">
              <span class="fas fa-info-circle me-1" aria-hidden="true"></span>
              Pengaturan lapangan, jam bermain, durasi laga, dan istirahat berlaku untuk seluruh kategori event ini.
            </div>

            <!-- Section 1: Lapangan Aktif -->
            <div class="border rounded p-3 mb-3 bg-body-tertiary">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="fs-10 fw-bold text-900 mb-0">1. Lapangan Aktif</h3>
                <a v-if="venuesUrl" :href="venuesUrl" class="fs-11 text-primary text-decoration-none">
                  <span class="fas fa-external-link-alt me-1" aria-hidden="true"></span>Kelola Venue &amp; Lapangan
                </a>
              </div>

              <div v-if="!allCourts.length" class="alert alert-subtle-warning py-2 px-3 mb-0 fs-10">
                <div>Belum ada master lapangan yang terhubung ke event ini.</div>
                <a v-if="venuesUrl" :href="venuesUrl" class="btn btn-xs btn-warning text-dark mt-2">
                  <span class="fas fa-map-marked-alt me-1" aria-hidden="true"></span>Buka Menu Venue &amp; Lapangan
                </a>
              </div>
              <div v-else class="row g-2">
                <div v-for="c in allCourts" :key="c.id" class="col-12 col-sm-6">
                  <label class="d-flex align-items-center gap-2 border rounded p-2 bg-body fs-10 mb-0" style="cursor: pointer;">
                    <input type="checkbox" class="form-check-input mt-0 flex-shrink-0" v-model="settings.venue_court_ids" :value="c.id">
                    <span class="text-truncate">{{ c.name }}</span>
                  </label>
                </div>
              </div>
            </div>

            <!-- Section 2: Jam Operasional & Durasi -->
            <div class="border rounded p-3 mb-3 bg-body-tertiary">
              <h3 class="fs-10 fw-bold text-900 mb-2">2. Jam Operasional &amp; Durasi Laga</h3>
              <div class="row g-2">
                <div class="col-6 col-sm-4">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="set-start">Mulai Harian (WIB)</label>
                  <input id="set-start" class="form-control form-control-sm" type="time" v-model="settings.start_time" required>
                </div>
                <div class="col-6 col-sm-4">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="set-end">Selesai Harian (WIB)</label>
                  <input id="set-end" class="form-control form-control-sm" type="time" v-model="settings.end_time_daily" required>
                </div>
                <div class="col-12 col-sm-4">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="set-break">Jeda Antar Laga (menit)</label>
                  <input id="set-break" class="form-control form-control-sm" type="number" min="0" max="1440" v-model.number="settings.break_between_games" required>
                </div>
                <div v-for="(name, key) in durations" class="col-4" :key="key">
                  <label class="form-label fs-11 fw-semi-bold mb-1" :for="'set-dur-' + key">Durasi {{ name }} (mnt)</label>
                  <input :id="'set-dur-' + key" class="form-control form-control-sm" type="number" min="1" max="1440" v-model.number="settings.durations[key]" required>
                </div>
              </div>
            </div>

            <!-- Section 3: Jadwal Istirahat -->
            <div class="border rounded p-3 bg-body-tertiary">
              <h3 class="fs-10 fw-bold text-900 mb-2">3. Jadwal Istirahat Event</h3>
              <div v-if="state.breaks.length" class="list-group list-group-flush mb-3 border rounded overflow-hidden">
                <div v-for="b in state.breaks" :key="b.id" class="list-group-item py-2 px-3 d-flex flex-wrap justify-content-between align-items-center gap-2 fs-10 bg-body">
                  <span>
                    <strong>{{ b.label || 'Istirahat' }}</strong> · {{ b.date }} · {{ b.start_time.slice(0, 5) }}–{{ b.end_time.slice(0, 5) }} WIB
                  </span>
                  <button type="button" class="btn btn-xs btn-outline-danger" :disabled="busy" @click="removeBreak(b)">Hapus</button>
                </div>
              </div>
              <p v-else class="fs-11 text-600 mb-2">Belum ada jeda istirahat terjadwal.</p>

              <div class="row g-2 align-items-end">
                <div class="col-12 col-sm-6">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="pause-label">Label Istirahat</label>
                  <input id="pause-label" class="form-control form-control-sm" v-model="pause.label" placeholder="Contoh: Ishoma">
                </div>
                <div class="col-12 col-sm-6">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="pause-date">Tanggal</label>
                  <input id="pause-date" class="form-control form-control-sm" type="date" v-model="pause.date">
                </div>
                <div class="col-6">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="pause-start">Mulai</label>
                  <input id="pause-start" class="form-control form-control-sm" type="time" v-model="pause.start_time">
                </div>
                <div class="col-6">
                  <label class="form-label fs-11 fw-semi-bold mb-1" for="pause-end">Selesai</label>
                  <input id="pause-end" class="form-control form-control-sm" type="time" v-model="pause.end_time">
                </div>
                <div class="col-12">
                  <button type="button" class="btn btn-xs btn-outline-primary" :disabled="busy || !pause.date || !pause.start_time || !pause.end_time" @click="addBreak">
                    <span class="fas fa-plus me-1" aria-hidden="true"></span>Simpan istirahat sekarang
                  </button>
                </div>
              </div>
            </div>
          </div>

          <div v-if="state.error" class="alert alert-danger py-2 px-3 mt-3 mb-0 fs-10" role="alert">{{ state.error }}</div>
        </div>

        <footer class="px-3 py-2 px-sm-4 py-sm-3 bg-body-tertiary border-top d-flex justify-content-end gap-2">
          <button type="button" class="btn btn-sm btn-falcon-default" @click="close" :disabled="busy">Tutup</button>
          <button type="submit" class="btn btn-sm btn-primary" :disabled="busy">
            <span v-if="busy" class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
            {{ busy ? 'Menyimpan…' : 'Simpan' }}
          </button>
        </footer>
      </form>
    </dialog>
  </div>
</template>

<script setup>
import { computed, nextTick, onMounted, ref } from 'vue';
import { useScheduler } from '../composables/useScheduler';
import {
  buildDailySlots,
  eventDays,
  formatDayLabel,
  gameClock,
  gameDate,
  gameDuration,
  movable,
  parseClock,
  suggestNextSlot,
  teamName,
  unscheduled,
} from '../schedule';
import ScheduleBoard from './ScheduleBoard.vue';
import BracketCanvas from './BracketCanvas.vue';
import PoolStage from './PoolStage.vue';
import StandingsStrip from './StandingsStrip.vue';
import ConfigPanel from './ConfigPanel.vue';
import ScoreInput from './ScoreInput.vue';

const props = defineProps({
  apiBase: String,
  eventId: [Number, String],
  venuesUrl: { type: String, default: '' },
});

const {
  state,
  activeCategory,
  pools,
  poolPhase,
  knockoutPhase,
  bracketNodes,
  clearMessages,
  loadConfig,
  setup,
  swapSeeds,
  seed,
  resetPhase,
  resetAll,
  recalculateSchedule,
  updateGame,
  finalizeGame,
  saveSettings,
  storeBreak,
  destroyBreak,
} = useScheduler(props.apiBase, props.eventId);

const tabs = { teams: 'Peserta', pools: 'Grup & klasemen', bracket: 'Bagan gugur', schedule: 'Jadwal & lapangan' };
const statuses = {
  registered: 'Terdaftar',
  verified: 'Terverifikasi',
  confirmed: 'Terkonfirmasi',
  attended: 'Hadir',
  cancelled: 'Batal',
  waiting_list: 'Daftar tunggu',
  rejected: 'Ditolak',
  revision_needed: 'Perlu revisi',
  pending_payment: 'Menunggu pembayaran',
};
const gender = { male: 'Putra', female: 'Putri', mixed: 'Campuran' };
const durations = { pool: 'Grup', knockout: 'Gugur', placement: 'Peringkat' };

const tab = ref('teams');
const filter = ref('all');
const teamQuery = ref('');
const modal = ref('');
const dialog = ref(null);
const game = ref(null);
const gameTime = ref('');
const courtId = ref(null);
const slotPickMode = ref(false);
const slotGameId = ref(null);
const settings = ref({});
const pause = ref({});
const seeds = ref([]);

const allCourts = computed(() => (state.allCourts.length ? state.allCourts : state.courts));
const busy = computed(() => state.loading || state.actionLoading);
const eligible = computed(() => state.participants.filter(p => !['cancelled', 'rejected', 'revision_needed', 'waiting_list'].includes(p.status)));
const filteredParticipants = computed(() => {
  const q = teamQuery.value.toLowerCase();
  if (!q) return state.participants;
  return state.participants.filter(p => String(p.team_name || '').toLowerCase().includes(q));
});
const playable = computed(() => state.games.filter(g => !g.is_bye && !['cancelled', 'bye'].includes(g.game_status)));
const unscheduledMovable = computed(() => state.games.filter(unscheduled));
const pending = computed(() => playable.value.filter(unscheduled).length);
const pickerDays = computed(() => eventDays(state.event, state.games));
const pickerDate = computed(() => gameDate(gameTime.value) || pickerDays.value[0] || '');
const pickerSlots = computed(() => {
  if (!pickerDate.value) return [];
  const dur = game.value ? gameDuration(game.value, state.phases, state.settings) : 60;
  const gap = Math.max(0, Number(state.settings?.break_between_games ?? 0));
  const activeClock = gameClock(gameTime.value);
  const dayCourtGames = courtId.value
    ? state.games.filter(g =>
        Number(g.id) !== Number(game.value?.id)
        && Number(g.venue_court_id) === Number(courtId.value)
        && gameDate(g.game_time) === pickerDate.value
        && !g.is_bye
        && !['cancelled', 'bye'].includes(g.game_status)
        && gameClock(g.game_time)
      ).map(g => {
        const s = parseClock(gameClock(g.game_time));
        const gd = gameDuration(g, state.phases, state.settings);
        return { match_label: g.match_label || `Laga #${g.id}`, start: s, end: s + gd + gap };
      })
    : [];

  return buildDailySlots(pickerDate.value, state.settings, state.breaks, dur).map(slot => {
    if (slot.type === 'break') {
      return { ...slot, disabled: true, selected: false, occupiedLabel: slot.label };
    }
    const clash = dayCourtGames.find(o => slot.startMin < o.end && (slot.endMin + gap) > o.start);
    return {
      ...slot,
      disabled: Boolean(clash),
      selected: activeClock === slot.start,
      occupiedLabel: clash ? clash.match_label : '',
    };
  });
});
const finished = computed(() => playable.value.filter(g => g.game_status === 'finished').length);
const isProtected = g => ['ongoing', 'live', 'finished'].includes(g.game_status);
const protectedResults = computed(() => state.games.some(isProtected));
const knockoutLocked = computed(() => state.games.some(g => g.tournament_phase_id === knockoutPhase.value?.id && isProtected(g)));
const finalNode = computed(() => bracketNodes.value.find(n => n.phase === 'knockout' && !n.next_node_id));
const thirdPlaceNode = computed(() => bracketNodes.value.find(n => n.phase === 'third_place'));

const bracketCapacity = computed(() => bracketNodes.value.filter(n => n.phase === 'knockout' && n.round === 1).length * 2);
const targetTeamCount = computed(() => Number(knockoutPhase.value?.config?.team_count || bracketCapacity.value || 0));
const minSeedCount = computed(() => (bracketCapacity.value > 0 ? Math.floor(bracketCapacity.value / 2) + 1 : 2));
const maxSeedCount = computed(() => bracketCapacity.value);
const activeSeedByes = computed(() => Math.max(0, bracketCapacity.value - seeds.value.length));
const recommendedKnockoutSize = computed(() => Math.max(2, Math.min(128, eligible.value.length || 2)));
const bracketOversized = computed(() => bracketCapacity.value > 0 && eligible.value.length >= 2 && eligible.value.length <= Math.floor(bracketCapacity.value / 2));
const bracketUndersized = computed(() => bracketCapacity.value > 0 && !pools.value.length && eligible.value.length > bracketCapacity.value);

const dialogTitle = computed(() => ({
  settings: 'Lapangan & waktu event',
  game: 'Atur jadwal pertandingan',
  seed: 'Tempatkan tim ke bagan gugur',
})[modal.value] || '');

const dialogSubtitle = computed(() => ({
  settings: 'Konfigurasi lapangan, jam main, dan jeda event',
  game: 'Tentukan lapangan dan waktu pertandingan',
  seed: activeCategory.value?.name || 'Susun unggulan babak pertama',
})[modal.value] || '');

const dialogIcon = computed(() => ({
  settings: 'fas fa-cog',
  game: 'fas fa-calendar-alt',
  seed: 'fas fa-users-cog',
})[modal.value] || 'fas fa-sliders-h');

const tabCount = (key) => {
  if (key === 'teams') return state.participants.length;
  if (key === 'pools') return pools.value.length;
  if (key === 'bracket') return bracketNodes.value.filter(n => n.node_type !== 'bye' && !n.game?.is_bye && n.game?.game_status !== 'bye').length;
  return playable.value.length;
};

const participantStatusBadge = (status) => ({
  confirmed: 'badge-subtle-success',
  attended: 'badge-subtle-success',
  verified: 'badge-subtle-info',
  registered: 'badge-subtle-primary',
  pending_payment: 'badge-subtle-warning',
  waiting_list: 'badge-subtle-info',
  revision_needed: 'badge-subtle-danger',
  rejected: 'badge-subtle-danger',
  cancelled: 'badge-subtle-secondary',
}[status] || 'badge-subtle-secondary');

const printView = () => window.print();

async function choose(id) {
  if (await loadConfig(id)) {
    tab.value = pools.value.length ? 'pools' : bracketNodes.value.length ? 'bracket' : state.games.length ? 'schedule' : 'teams';
    filter.value = 'all';
    teamQuery.value = '';
  }
}

onMounted(() => choose(null));
const reload = () => loadConfig();
const showSchedule = value => { filter.value = value; tab.value = 'schedule'; };
const close = () => { if (!busy.value) { modal.value = ''; dialog.value?.close(); } };

async function open(name) {
  clearMessages();
  modal.value = name;
  await nextTick();
  if (['settings', 'game', 'seed'].includes(name)) {
    if (!dialog.value.open) dialog.value.showModal();
  }
}

const openConfig = () => open('config');

async function configure(payload) {
  const existing = state.phases.find(p => p.phase_type === payload.phase_type);
  if (existing?.games?.length && !confirm('Susun ulang ' + existing.name + '? Jadwal dan penempatan tim babak ini akan diganti.')) return;
  if (await setup(payload)) {
    close();
    tab.value = { pool: 'pools', knockout: 'bracket', placement: 'schedule' }[payload.phase_type];
  }
}

async function resizeKnockoutBracket() {
  if (!knockoutPhase.value) return;
  const targetSize = recommendedKnockoutSize.value;
  if (!confirm(`Sesuaikan kapasitas bagan gugur menjadi ${targetSize} tim? Penempatan dan jadwal bagan gugur kategori ini akan disusun ulang.`)) return;
  await setup({
    phase_type: 'knockout',
    name: knockoutPhase.value.name || 'Gugur',
    config: {
      bracket_size: targetSize,
      team_count: targetSize,
      third_place_match: targetSize >= 4 && Boolean(knockoutPhase.value.config?.third_place_match),
    },
  });
}

async function resizeFromSeedModal() {
  if (!knockoutPhase.value) return;
  const targetSize = recommendedKnockoutSize.value;
  if (!confirm(`Sesuaikan kapasitas bagan gugur menjadi ${targetSize} tim?`)) return;
  const ok = await setup({
    phase_type: 'knockout',
    name: knockoutPhase.value.name || 'Gugur',
    config: {
      bracket_size: targetSize,
      team_count: targetSize,
      third_place_match: targetSize >= 4 && Boolean(knockoutPhase.value.config?.third_place_match),
    },
  });
  if (ok) {
    openSeed();
  }
}

function openScore(target) {
  if (!target.team_a_id || !target.team_b_id || target.is_bye || ['bye', 'cancelled'].includes(target.game_status)) {
    state.error = 'Pastikan kedua tim sudah ditempatkan dan laga tidak dibatalkan.';
    return;
  }
  game.value = target;
  open('score');
}

async function saveScore({ gameId, scoreA, scoreB }) {
  if (await finalizeGame(gameId, scoreA, scoreB)) close();
}

async function quickScheduleGame({ gameId, venue_court_id, game_time }) {
  await updateGame(gameId, { venue_court_id, game_time });
}

function onSlotGameChange() {
  const found = state.games.find(g => Number(g.id) === Number(slotGameId.value));
  if (found) game.value = found;
}

function selectPickerDay(day) {
  const clock = gameClock(gameTime.value);
  if (clock) {
    gameTime.value = `${day}T${clock}`;
    return;
  }
  const dur = game.value ? gameDuration(game.value, state.phases, state.settings) : 60;
  const suggestion = courtId.value
    ? suggestNextSlot(courtId.value, state.games, state.phases, state.settings, state.breaks, state.event, day, dur, game.value?.id)
    : null;
  gameTime.value = suggestion?.date === day ? suggestion.datetime : `${day}T${(state.settings?.start_time || '08:00').slice(0, 5)}`;
}

function selectPickerSlot(slot) {
  if (slot.disabled || !pickerDate.value) return;
  gameTime.value = `${pickerDate.value}T${slot.start}`;
}

function editGame(target, court, presetDateTime) {
  if (target === null) {
    const first = unscheduledMovable.value[0];
    if (!first) return;
    slotPickMode.value = true;
    slotGameId.value = first.id;
    game.value = first;
    courtId.value = court ?? (state.courts[0]?.id ?? null);
    gameTime.value = presetDateTime || '';
    open('game');
    return;
  }

  if (!movable(target)) return;
  slotPickMode.value = false;
  slotGameId.value = target.id;
  game.value = target;
  courtId.value = court === undefined ? (target.venue_court_id ?? (state.courts[0]?.id ?? null)) : court;

  if (presetDateTime) {
    gameTime.value = presetDateTime;
  } else if (target.game_time) {
    gameTime.value = target.game_time.slice(0, 16);
  } else if (courtId.value) {
    const dur = gameDuration(target, state.phases, state.settings);
    const suggestion = suggestNextSlot(courtId.value, state.games, state.phases, state.settings, state.breaks, state.event, null, dur, target.id);
    gameTime.value = suggestion?.datetime || '';
  } else {
    gameTime.value = '';
  }
  open('game');
}

function openSettings() {
  const data = state.settings || {};
  const defaults = data.durations?.default ?? data.durations?.game ?? 60;
  settings.value = {
    start_time: (data.start_time || '08:00').slice(0, 5),
    end_time_daily: (data.end_time_daily || '21:00').slice(0, 5),
    break_between_games: data.break_between_games ?? 0,
    venue_court_ids: state.courts.map(c => c.id),
    durations: { pool: defaults, knockout: defaults, placement: defaults, ...(data.durations || {}) },
  };
  pause.value = {
    label: '',
    date: state.event.starts_at?.slice(0, 10) || '',
    start_time: '12:00',
    end_time: '13:00',
  };
  open('settings');
}

async function addBreak() {
  if (await storeBreak(pause.value)) pause.value.label = '';
}

function removeBreak(b) {
  if (confirm('Hapus istirahat ' + b.date + ' untuk seluruh event?')) destroyBreak(b.id);
}

function openSeed() {
  const count = bracketNodes.value.filter(n => n.phase === 'knockout' && n.round === 1).length * 2;
  const fullSeeds = Array(count).fill(null);
  const ordered = bracketNodes.value.filter(n => n.phase === 'knockout' && n.round === 1).sort((a, b) => a.match_order - b.match_order);
  let slots = [1, 2];
  while (slots.length < count) {
    const nextSize = slots.length * 2;
    slots = slots.flatMap((n, idx) => (idx % 2 === 0 ? [n, nextSize + 1 - n] : [nextSize + 1 - n, n]));
  }
  ordered.forEach((node, i) => {
    fullSeeds[slots[i * 2] - 1] = node.game?.team_a_id ?? null;
    fullSeeds[slots[i * 2 + 1] - 1] = node.game?.team_b_id ?? null;
  });

  const poolReady = !fullSeeds.some(Boolean) && pools.value.length * 2 === count && poolPhase.value?.games?.every(g => g.game_status === 'finished');
  if (poolReady) {
    const teams = pools.value.map(pool => pool.teams.slice().sort((a, b) => a.rank - b.rank));
    ordered.forEach((_, i) => {
      const opposite = i % 2 ? i - 1 : i + 1;
      fullSeeds[slots[i * 2] - 1] = teams[i]?.[0]?.event_participant_id ?? null;
      fullSeeds[slots[i * 2 + 1] - 1] = teams[opposite]?.[1]?.event_participant_id ?? null;
    });
  }

  const minCount = Math.floor(count / 2) + 1;
  let desiredCount;
  if (fullSeeds.some(Boolean)) {
    const lastFilled = fullSeeds.reduce((acc, v, idx) => (v ? idx + 1 : acc), 0);
    desiredCount = Math.max(minCount, Math.min(count, lastFilled));
  } else {
    const fallbackCount = targetTeamCount.value || eligible.value.length || minCount;
    desiredCount = Math.max(minCount, Math.min(count, fallbackCount));
  }

  const activeSeeds = fullSeeds.slice(0, desiredCount);
  if (!activeSeeds.some(Boolean) && !pools.value.length && eligible.value.length <= count) {
    eligible.value.slice(0, desiredCount).forEach((team, i) => { activeSeeds[i] = team.id; });
  }
  seeds.value = activeSeeds;
  open('seed');
}

function addSeedSlot() {
  if (seeds.value.length < maxSeedCount.value) {
    seeds.value.push(null);
  }
}

function removeSeedSlot() {
  if (seeds.value.length > minSeedCount.value) {
    seeds.value.pop();
  }
}

function autoFillSeeds() {
  const next = Array(seeds.value.length).fill(null);
  eligible.value.slice(0, next.length).forEach((team, i) => {
    next[i] = team.id;
  });
  seeds.value = next;
}

function shuffleSeeds() {
  const list = eligible.value.slice(0, seeds.value.length).map(t => t.id);
  for (let i = list.length - 1; i > 0; i--) {
    const j = Math.floor(Math.random() * (i + 1));
    [list[i], list[j]] = [list[j], list[i]];
  }
  const next = Array(seeds.value.length).fill(null);
  list.forEach((id, i) => { next[i] = id; });
  seeds.value = next;
}

function clearSeeds() {
  seeds.value = Array(seeds.value.length).fill(null);
}

async function submitDialog() {
  if (busy.value) return;
  if (modal.value === 'seed') {
    const chosen = seeds.value.filter(Boolean);
    if (chosen.length < minSeedCount.value || seeds.value.slice(0, chosen.length).includes(null)) {
      state.error = `Isi minimal ${minSeedCount.value} tim secara berurutan tanpa slot kosong di tengah.`;
      return;
    }
    if (!confirm('Terapkan urutan unggulan ke babak pertama?')) return;
    if (await seed(chosen)) close();
  } else if (modal.value === 'settings') {
    if (await saveSettings(settings.value)) close();
  } else if (await updateGame(game.value.id, { venue_court_id: courtId.value, game_time: gameTime.value || null })) {
    close();
  }
}

const confirmRecalculateSchedule = async () => {
  if (confirm('Susun ulang jadwal kategori terpilih? Waktu dan lapangan laga yang belum dimulai dapat berubah.')) await recalculateSchedule();
};

function confirmReset() {
  if (confirm('Hapus bagan, grup, dan jadwal babak kategori ' + activeCategory.value.name + '? Tindakan ini tidak bisa dibatalkan.')) resetAll();
}

function confirmPhaseReset(id) {
  if (confirm('Kosongkan grup dan jadwal babak ini? Tindakan ini tidak bisa dibatalkan.')) resetPhase(id);
}
</script>

<style scoped>
.scheduler-app {
  min-width: 0;
  overflow-wrap: anywhere;
  padding-bottom: 3rem;
}
.scheduler-app .nav-link {
  font-size: .85rem;
  padding: .45rem .8rem;
}
.scheduler-app select {
  max-width: 100%;
}
.t-dialog {
  border: 1px solid var(--falcon-border-color, #d8e2ef);
  border-radius: .75rem;
  background: var(--falcon-body-bg, #ffffff);
  color: inherit;
  width: min(94vw, 42rem);
  max-height: 90dvh;
  box-shadow: 0 1rem 2.5rem rgba(11, 23, 39, 0.22);
}
.t-dialog::backdrop {
  background: rgba(7, 23, 46, 0.6);
}
@media (max-width: 767px) {
  .scheduler-app .t-navigation {
    display: grid !important;
    grid-template-columns: 1fr 1fr;
    white-space: normal;
  }
  .scheduler-app .nav-link {
    width: 100%;
    justify-content: center;
    font-size: .8rem;
    padding: .5rem .35rem;
  }
  .t-choice {
    width: 100%;
  }
  .t-choice select {
    min-width: 0;
    flex: 1;
  }
}
@media print {
  .scheduler-app {
    padding-bottom: 0;
  }
}
</style>
