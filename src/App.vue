<script setup>
import { ref, computed, onMounted } from 'vue'
import NewsRadar from './components/NewsRadar.vue'
import MediaLibrary from './components/MediaLibrary.vue'
import {
  Activity, ArrowUpRight, Bell, Bot, CalendarDays, Check, ChevronDown,
  CircleAlert, Clock3, Eye, FileImage, Flame, FolderOpen, Gauge, Image,
  LayoutDashboard, Link2, Newspaper, Plus, Search, Send, Settings,
  ShieldCheck, Sparkles, TrendingUp, UploadCloud, Users, Video, Zap
} from 'lucide-vue-next'

const activeNav = ref('Dashboard')
const period = ref('7 hari terakhir')
const showAll = ref(false)
const nav = [
  { label: 'Dashboard', icon: LayoutDashboard, group: 'UTAMA' },
  { label: 'News Radar', icon: Newspaper, group: 'UTAMA' },
  { label: 'Editorial Desk', icon: ShieldCheck, group: 'UTAMA' },
  { label: 'Content Studio', icon: Sparkles, group: 'PRODUKSI' },
  { label: 'Media Library', icon: FolderOpen, group: 'PRODUKSI' },
  { label: 'Approval Center', icon: Check, group: 'PUBLIKASI' },
  { label: 'Publishing', icon: Send, group: 'PUBLIKASI' },
  { label: 'Analytics', icon: TrendingUp, group: 'PUBLIKASI' },
  { label: 'Automation', icon: Bot, group: 'SISTEM' },
  { label: 'Pengaturan', icon: Settings, group: 'SISTEM' }
]
const stats = ref([
  { label: 'Berita ditemukan', value: '—', change: 'Database', icon: Newspaper, tone: 'yellow', note: 'memuat data' },
  { label: 'Konten diproduksi', value: '—', change: 'Database', icon: Image, tone: 'red', note: 'memuat data' },
  { label: 'Menunggu approval', value: '—', change: 'Approval', icon: Clock3, tone: 'orange', note: 'memuat data' },
  { label: 'Berhasil terbit', value: '—', change: 'Buffer', icon: Send, tone: 'green', note: 'memuat data' }
])
const apiStatus = ref('Memuat data server')
const apiError = ref(false)

onMounted(async () => {
  try {
    const response = await fetch('/api/v1/dashboard', { headers: { Accept: 'application/json' } })
    if (!response.ok) throw new Error('API tidak merespons')
    const result = await response.json()
    const counts = result?.data?.counts ?? {}
    stats.value[0].value = String(counts.articles ?? 0)
    stats.value[1].value = String(counts.projects ?? 0)
    stats.value[2].value = String(counts.pending_approvals ?? 0)
    stats.value[3].value = String(counts.published ?? 0)
    stats.value[0].note = 'artikel tersimpan'
    stats.value[1].note = 'proyek konten'
    stats.value[2].note = 'perlu persetujuan'
    stats.value[3].note = 'publikasi tercatat'
    apiStatus.value = 'Data server terhubung'
  } catch (error) {
    apiStatus.value = 'API belum terhubung'
    apiError.value = true
    stats.value.forEach((item) => {
      item.value = '—'
      item.note = 'menunggu koneksi server'
    })
  }
})
const stories = [
  { category: 'NASIONAL', title: 'Pembaruan isu kebocoran data paspor: otoritas masih melakukan pemeriksaan', source: 'Pantauan editorial', time: '12 menit lalu', score: 'TINGGI', color: 'red' },
  { category: 'VIRAL & TRENDING', title: 'Topik perbincangan warganet meningkat tajam di berbagai platform', source: 'Radar sosial', time: '34 menit lalu', score: 'TINGGI', color: 'yellow' },
  { category: 'HIBURAN', title: 'Kabar terbaru dunia musik dan selebriti menjadi sorotan pengguna', source: 'Desk hiburan', time: '1 jam lalu', score: 'SEDANG', color: 'purple' }
]
const tasks = [
  { title: 'Carousel berita pilihan', detail: '6 slide · Desain Kiri', status: 'Menunggu approval', tone: 'pending', time: 'Hari ini, 10:30' },
  { title: 'Reels berita trending', detail: 'Video pendek · 30 detik', status: 'Draft', tone: 'draft', time: 'Hari ini, 13:00' },
  { title: 'Carousel hiburan', detail: '5 slide · Desain Kanan', status: 'Terjadwal', tone: 'scheduled', time: 'Besok, 11:00' }
]
const visibleStories = computed(() => showAll.value ? stories : stories.slice(0, 2))
</script>

<template>
  <div class="app-shell">
    <aside class="sidebar">
      <div class="brand">
        <div class="brand-mark"><span>L</span><i>!</i></div>
        <div><strong>LAMBE KUMIS</strong><small>ROBOT COMMAND CENTER</small></div>
      </div>
      <div class="workspace"><div class="workspace-dot"></div><div><b>Workspace Utama</b><small>@lambe.kumis</small></div><ChevronDown :size="15" /></div>
      <nav>
        <template v-for="group in ['UTAMA','PRODUKSI','PUBLIKASI','SISTEM']" :key="group">
          <p class="nav-label">{{ group }}</p>
          <button v-for="item in nav.filter(n => n.group === group)" :key="item.label" :class="['nav-item', { active: activeNav === item.label }]" @click="activeNav = item.label">
            <component :is="item.icon" :size="17" stroke-width="1.8" />
            <span>{{ item.label }}</span><em v-if="item.count">{{ item.count }}</em>
          </button>
        </template>
      </nav>
      <div class="sidebar-bottom">
        <div class="robot-status"><span class="pulse"></span><div><b>Robot aktif</b><small>Semua sistem normal</small></div><span class="online">ON</span></div>
        <div class="profile"><div class="avatar">FH</div><div><b>Abang Bos</b><small>Administrator</small></div><ChevronDown :size="15"/></div>
      </div>
    </aside>

    <main class="main">
      <header class="topbar">
        <div class="breadcrumb">Workspace <span>/</span> <b>{{ activeNav }}</b></div>
        <div class="top-actions"><div class="system-pill"><span></span> Sistem operasional</div><button class="icon-btn"><Search :size="18"/></button><button class="icon-btn notification"><Bell :size="18"/><i></i></button><div class="top-avatar">FH</div></div>
      </header>

      <section class="page">
        <NewsRadar v-if="activeNav === 'News Radar'" />
        <MediaLibrary v-else-if="activeNav === 'Media Library'" />
        <template v-else>
        <div class="welcome-row">
          <div><div class="eyebrow"><span class="eyebrow-line"></span MONDAY, 30 NOVEMBER 2026</div><h1>Command <span>Center.</span></h1><p>Pantau berita, produksi konten, dan publikasi Lambe Kumis dari satu tempat.</p></div>
          <div class="welcome-actions"><button class="btn-secondary"><CalendarDays :size="16"/> {{ period }} <ChevronDown :size="14"/></button><button class="btn-primary"><Plus :size="17"/> Buat konten</button></div>
          </div>
        </div>

        <div class="hero-strip">
          <div class="hero-icon"><Bot :size="25"/></div>
          <div class="hero-copy"><b>Robot Lambe Kumis siap bekerja</b><span>{{ apiStatus }} · Publikasi tetap memerlukan persetujuan Abang Bos.</span></div>
          <div class="hero-right"><span :class="['live-dot', { offline: apiError }]"></span> {{ apiError ? 'SERVER OFFLINE' : 'SERVER STATUS' }}</div>
        </div>

        <div class="section-head"><div><h2>Ringkasan performa</h2><p>Aktivitas workspace dalam {{ period.toLowerCase() }}</p></div><button class="text-button">Lihat laporan <ArrowUpRight :size="15"/></button></div>
        <div class="stats-grid">
          <article v-for="s in stats" :key="s.label" class="stat-card"><div class="stat-top"><span>{{ s.label }}</span><div :class="['stat-icon', s.tone]"><component :is="s.icon" :size="18"/></div></div><div class="stat-value">{{ s.value }}</div><div class="stat-bottom"><span :class="['change', s.tone]">{{ s.change }}</span><span>{{ s.note }}</span></div></article>
        </div>

        <div class="content-grid">
          <section class="panel radar-panel">
            <div class="panel-head"><div><div class="panel-kicker"><Flame :size="14"/> RADAR BERITA</div><h2>Topik yang sedang bergerak</h2><p>Hasil pantauan untuk bahan editorial.</p></div><button class="small-outline" @click="activeNav='News Radar'">Buka radar <ArrowUpRight :size="14"/></button></div>
            <div class="story-list">
              <article v-for="(story, i) in visibleStories" :key="story.title" class="story">
                <div class="story-index">0{{ i + 1 }}</div><div class="story-body"><div class="story-meta"><span :class="['category', story.color]">{{ story.category }}</span><span>{{ story.time }}</span></div><h3>{{ story.title }}</h3><small>{{ story.source }}</small></div><span :class="['score', story.color]">{{ story.score }}</span>
              </article>
            </div>
            <button class="view-all" @click="showAll = !showAll">{{ showAll ? 'Tampilkan lebih sedikit' : 'Tampilkan semua pantauan' }} <ChevronDown :size="15"/></button>
          </section>

          <section class="panel production-panel">
            <div class="panel-head"><div><div class="panel-kicker"><Zap :size="14"/> PRODUKSI</div><h2>Alur konten</h2><p>Status pekerjaan terbaru.</p></div><button class="icon-btn"><ArrowUpRight :size="17"/></button></div>
            <div class="task-list"><article v-for="task in tasks" :key="task.title" class="task"><div class="task-icon"><FileImage :size="17"/></div><div class="task-main"><b>{{ task.title }}</b><small>{{ task.detail }} · {{ task.time }}</small></div><span :class="['status', task.tone]">{{ task.status }}</span></article></div>
            <button class="view-all" @click="activeNav='Approval Center'">Buka pusat persetujuan <ArrowUpRight :size="15"/></button>
          </section>
        </div>

        <div class="bottom-grid">
          <section class="panel quick-panel"><div class="panel-head"><div><div class="panel-kicker"><Gauge :size="14"/> AKSES CEPAT</div><h2>Mulai pekerjaan</h2></div></div><div class="quick-actions"><button @click="activeNav='News Radar'"><div class="quick-icon yellow"><Newspaper :size="19"/></div><b>Cari berita</b><small>Temukan topik viral</small></button><button @click="activeNav='Content Studio'"><div class="quick-icon red"><Sparkles :size="19"/></div><b>Buat carousel</b><small>Produksi konten visual</small></button><button @click="activeNav='Media Library'"><div class="quick-icon blue"><UploadCloud :size="19"/></div><b>Media library</b><small>Kelola aset gambar</small></button><button @click="activeNav='Publishing'"><div class="quick-icon green"><Send :size="19"/></div><b>Publikasi</b><small>Kelola jadwal konten</small></button></div></section>
          <section class="panel connection-panel"><div class="panel-head"><div><div class="panel-kicker"><Link2 :size="14"/> INTEGRASI</div><h2>Koneksi layanan</h2></div><button class="text-button">Pengaturan <ArrowUpRight :size="14"/></button></div><div class="connection-row"><div class="connection-logo buffer">B</div><div><b>Buffer</b><small>Instagram · @lambe.kumis</small></div><span class="connected"><Check :size="13"/> Terhubung</span></div><div class="connection-row"><div class="connection-logo storage"><FolderOpen :size="17"/></div><div><b>Local Media Storage</b><small>Server sendiri · HTTPS diperlukan</small></div><span class="setup">Perlu konfigurasi</span></div><div class="connection-row"><div class="connection-logo ai"><Sparkles :size="17"/></div><div><b>OpenAI</b><small>AI editorial & image generation</small></div><span class="setup">Perlu konfigurasi</span></div></section>
        </div>
        <footer><span>ROBOT LAMBE KUMIS <b>v0.1.0</b></span><span>Built for editorial control. <i>Stay factual, stay viral.</i></span></footer>
        </template>
      </section>
    </main>
  </div>
</template>