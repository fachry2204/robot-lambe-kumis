<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { Search, RefreshCw, ChevronLeft, ChevronRight, Newspaper, ExternalLink, AlertCircle } from 'lucide-vue-next'

const articles = ref([])
const categories = ref([])
const meta = ref({ current_page: 1, last_page: 1, per_page: 15, total: 0 })
const search = ref('')
const category = ref('')
const status = ref('')
const sort = ref('latest')
const page = ref(1)
const loading = ref(false)
const error = ref('')
const sources = ref([])
const sourceName = ref('')
const sourceUrl = ref('')
const adminToken = ref('')
const sourceLoading = ref(false)
const sourceMessage = ref('')
const sourceError = ref('')
let requestId = 0

const hasFilters = computed(() => Boolean(search.value || category.value || status.value))
const rangeLabel = computed(() => {
  if (!meta.value.total) return 'Belum ada berita tersimpan'
  const start = (meta.value.current_page - 1) * meta.value.per_page + 1
  const end = Math.min(meta.value.current_page * meta.value.per_page, meta.value.total)
  return `Menampilkan ${start}–${end} dari ${meta.value.total} berita`
})

async function loadSources() {
  try {
    const response = await fetch('/api/v1/news-sources', { headers: { Accept: 'application/json' } })
    if (!response.ok) throw new Error('Server merespons HTTP ' + response.status)
    const result = await response.json()
    sources.value = Array.isArray(result.data) ? result.data : []
  } catch (err) {
    sourceError.value = err instanceof Error ? err.message : 'Gagal memuat sumber berita.'
  }
}

function adminHeaders() {
  return { Accept: 'application/json', 'Content-Type': 'application/json', 'X-News-Radar-Token': adminToken.value.trim() }
}

async function addSource() {
  sourceLoading.value = true
  sourceError.value = ''
  sourceMessage.value = ''
  try {
    const response = await fetch('/api/v1/news-sources', {
      method: 'POST',
      headers: adminHeaders(),
      body: JSON.stringify({ name: sourceName.value.trim(), url: sourceUrl.value.trim(), is_active: true })
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'HTTP ' + response.status)
    sourceName.value = ''
    sourceUrl.value = ''
    sourceMessage.value = 'Sumber RSS berhasil ditambahkan.'
    await loadSources()
  } catch (err) {
    sourceError.value = err instanceof Error ? err.message : 'Gagal menambahkan sumber.'
  } finally {
    sourceLoading.value = false
  }
}

async function toggleSource(source) {
  sourceLoading.value = true
  sourceError.value = ''
  try {
    const response = await fetch('/api/v1/news-sources/' + source.id, {
      method: 'PATCH',
      headers: adminHeaders(),
      body: JSON.stringify({ is_active: !source.is_active })
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'HTTP ' + response.status)
    await loadSources()
  } catch (err) {
    sourceError.value = err instanceof Error ? err.message : 'Gagal mengubah sumber.'
  } finally {
    sourceLoading.value = false
  }
}

async function deleteSource(source) {
  if (!window.confirm('Hapus sumber ' + source.name + '? Artikel yang sudah terkumpul tetap disimpan.')) return
  sourceLoading.value = true
  sourceError.value = ''
  try {
    const response = await fetch('/api/v1/news-sources/' + source.id, {
      method: 'DELETE',
      headers: adminHeaders()
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'HTTP ' + response.status)
    sourceMessage.value = 'Sumber ' + source.name + ' berhasil dihapus. Artikel lama tetap tersimpan.'
    await loadSources()
  } catch (err) {
    sourceError.value = err instanceof Error ? err.message : 'Gagal menghapus sumber.'
  } finally {
    sourceLoading.value = false
  }
}

async function fetchSource(source) {
  sourceLoading.value = true
  sourceError.value = ''
  sourceMessage.value = ''
  try {
    const response = await fetch('/api/v1/news-sources/' + source.id + '/fetch', {
      method: 'POST',
      headers: adminHeaders()
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'HTTP ' + response.status)
    sourceMessage.value = source.name + ': ' + result.data.created + ' berita baru, ' + result.data.duplicates + ' duplikat.'
    await Promise.all([loadSources(), loadArticles()])
  } catch (err) {
    sourceError.value = err instanceof Error ? err.message : 'Gagal mengambil RSS.'
  } finally {
    sourceLoading.value = false
  }
}

async function loadArticles() {
  const currentRequest = ++requestId
  loading.value = true
  error.value = ''
  const params = new URLSearchParams({
    page: String(page.value),
    per_page: '15',
    sort: sort.value
  })
  if (search.value.trim()) params.set('q', search.value.trim())
  if (category.value) params.set('category', category.value)
  if (status.value) params.set('status', status.value)

  try {
    const response = await fetch(`/api/v1/news?${params.toString()}`, {
      headers: { Accept: 'application/json' }
    })
    if (!response.ok) throw new Error(`Server merespons HTTP ${response.status}`)
    const result = await response.json()
    if (currentRequest !== requestId) return
    articles.value = Array.isArray(result.data) ? result.data : []
    meta.value = result.meta ?? { current_page: 1, last_page: 1, per_page: 15, total: 0 }
    categories.value = Array.isArray(meta.value.categories) ? meta.value.categories : []
  } catch (err) {
    if (currentRequest !== requestId) return
    error.value = err instanceof Error ? err.message : 'Gagal memuat berita.'
    articles.value = []
  } finally {
    if (currentRequest === requestId) loading.value = false
  }
}

function applyFilters() {
  page.value = 1
  loadArticles()
}
function changePage(nextPage) {
  if (nextPage < 1 || nextPage > meta.value.last_page) return
  page.value = nextPage
  loadArticles()
}
function clearFilters() {
  search.value = ''
  category.value = ''
  status.value = ''
  sort.value = 'latest'
  page.value = 1
  loadArticles()
}

watch([category, status, sort], applyFilters)
onMounted(() => { loadArticles(); loadSources() })
</script>

<template>
  <div class="news-radar-page">
    <div class="news-page-heading">
      <div>
        <div class="eyebrow"><span class="eyebrow-line"></span> MONITORING &amp; INTELLIGENCE</div>
        <h1>News <span>Radar.</span></h1>
        <p>Pantau, cari, dan seleksi berita yang tersimpan untuk bahan editorial Lambe Kumis.</p>
      </div>
      <button class="btn-secondary" :disabled="loading" @click="loadArticles"><RefreshCw :size="15" :class="{ 'spin': loading }"/> Muat ulang daftar</button>
    </div>

    <div class="news-summary-strip">
      <div class="news-summary-icon"><Newspaper :size="21"/></div>
      <div><b>{{ meta.total }} berita dalam database</b><span>{{ rangeLabel }}</span></div>
      <span class="news-api-state"><i></i> API TERHUBUNG</span>
    </div>

    <section class="panel news-browser">
      <div class="news-filter-row">
        <form class="news-search" @submit.prevent="applyFilters">
          <Search :size="17"/>
          <input v-model="search" type="search" placeholder="Cari judul atau ringkasan berita..." aria-label="Cari berita"/>
          <button type="submit">Cari</button>
        </form>
        <select v-model="category" aria-label="Filter kategori">
          <option value="">Semua kategori</option>
          <option v-for="item in categories" :key="item" :value="item">{{ item }}</option>
        </select>
        <select v-model="status" aria-label="Filter status editorial">
          <option value="">Semua status</option>
          <option value="inbox">Inbox</option>
          <option value="selected">Selected</option>
          <option value="rejected">Rejected</option>
        </select>
        <select v-model="sort" aria-label="Urutkan berita">
          <option value="latest">Terbaru</option>
          <option value="importance">Skor tertinggi</option>
        </select>
      </div>

      <div v-if="error" class="news-message news-error">
        <AlertCircle :size="19"/>
        <div><b>Berita gagal dimuat</b><span>{{ error }}</span></div>
        <button @click="loadArticles">Coba lagi</button>
      </div>
      <div v-else-if="loading && !articles.length" class="news-message">
        <RefreshCw :size="19" class="spin"/>
        <div><b>Mengambil data berita...</b><span>Menghubungkan ke database News Radar.</span></div>
      </div>
      <div v-else-if="!articles.length" class="news-empty">
        <div class="news-empty-icon"><Newspaper :size="27"/></div>
        <h2>{{ hasFilters ? 'Tidak ada berita yang cocok' : 'Belum ada berita masuk' }}</h2>
        <p>{{ hasFilters ? 'Coba ubah kata kunci atau filter pencarian.' : 'API database sudah terhubung, tetapi belum ada artikel tersimpan. Muat ulang hanya memeriksa database; berita baru memerlukan sumber RSS/API aktif dan proses pengambilan berita.' }}</p>
        <button v-if="hasFilters" class="btn-secondary" @click="clearFilters">Hapus semua filter</button>
      </div>
      <div v-else class="news-article-list">
        <article v-for="article in articles" :key="article.id" class="news-article">
          <div class="news-article-main">
            <div class="news-article-meta">
              <span class="category yellow">{{ article.category || 'TANPA KATEGORI' }}</span>
              <span>{{ article.source || 'Sumber tidak diketahui' }}</span>
              <span>{{ article.published_at ? new Date(article.published_at).toLocaleString('id-ID') : 'Tanggal tidak tersedia' }}</span>
            </div>
            <h3>{{ article.title }}</h3>
            <p v-if="article.excerpt">{{ article.excerpt }}</p>
            <div class="news-article-footer">
              <span :class="['news-status', article.editorial_status]">{{ article.editorial_status || 'inbox' }}</span>
              <span>Skor kepentingan: <b>{{ article.importance_score ?? 0 }}</b></span>
              <a v-if="article.url" :href="article.url" target="_blank" rel="noopener noreferrer">Buka sumber <ExternalLink :size="12"/></a>
            </div>
          </div>
        </article>
      </div>

      <div v-if="meta.total > 0" class="news-pagination">
        <span>{{ rangeLabel }}</span>
        <div>
          <button :disabled="page <= 1 || loading" aria-label="Halaman sebelumnya" @click="changePage(page - 1)"><ChevronLeft :size="16"/></button>
          <b>{{ meta.current_page }} / {{ meta.last_page }}</b>
          <button :disabled="page >= meta.last_page || loading" aria-label="Halaman berikutnya" @click="changePage(page + 1)"><ChevronRight :size="16"/></button>
        </div>
      </div>
    </section>

    <section class="panel source-manager">
      <div class="panel-head">
        <div>
          <div class="panel-kicker"><Newspaper :size="14"/> SUMBER BERITA</div>
          <h2>News Source Manager</h2>
          <p>Kelola feed RSS dan ambil artikel ke inbox editorial.</p>
        </div>
        <span class="source-count">{{ sources.length }} sumber</span>
      </div>
      <div class="source-admin-key">
        <label for="news-admin-token">Token administrator</label>
        <input id="news-admin-token" v-model="adminToken" type="password" autocomplete="off" placeholder="Masukkan NEWS_RADAR_ADMIN_TOKEN dari server"/>
        <small>Token hanya digunakan di sesi halaman ini dan tidak disimpan ke database.</small>
      </div>
      <form class="source-add-form" @submit.prevent="addSource">
        <input v-model="sourceName" required maxlength="255" placeholder="Nama sumber, misalnya Kompas"/>
        <input v-model="sourceUrl" required type="url" maxlength="2048" placeholder="URL RSS/Atom, misalnya https://contoh.com/feed"/>
        <button class="btn-primary" type="submit" :disabled="sourceLoading || !adminToken.trim() || !sourceName.trim() || !sourceUrl.trim()">Tambah sumber</button>
      </form>
      <div v-if="sourceMessage" class="source-feedback success">{{ sourceMessage }}</div>
      <div v-if="sourceError" class="source-feedback error">{{ sourceError }}</div>
      <div v-if="!sources.length" class="source-empty">Belum ada sumber RSS. Tambahkan URL feed untuk mulai mengumpulkan berita.</div>
      <div v-else class="source-list">
        <div v-for="source in sources" :key="source.id" class="source-item">
          <div class="source-item-main">
            <b>{{ source.name }}</b>
            <a :href="source.url" target="_blank" rel="noopener noreferrer">{{ source.url }}</a>
            <small>{{ source.articles_count ?? 0 }} artikel · {{ source.is_active ? 'Aktif' : 'Nonaktif' }}</small>
          </div>
          <div class="source-actions">
            <button class="btn-secondary" :disabled="sourceLoading || !adminToken.trim() || !source.is_active" @click="fetchSource(source)">
              <RefreshCw :size="14" :class="{ spin: sourceLoading }"/> Ambil RSS
            </button>
            <button class="btn-secondary" :disabled="sourceLoading || !adminToken.trim()" @click="toggleSource(source)">{{ source.is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
            <button class="source-delete" :disabled="sourceLoading || !adminToken.trim()" @click="deleteSource(source)">Hapus</button>
          </div>
        </div>
      </div>
      <p class="source-note">Artikel yang diambil masuk ke status <b>inbox</b>. Tidak ada publikasi otomatis.</p>
    </section>
  </div>
</template>
