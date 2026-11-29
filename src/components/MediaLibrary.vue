<script setup>
import { computed, onMounted, ref } from 'vue'
import { UploadCloud, Image as ImageIcon, Copy, RefreshCw, Trash2, ExternalLink, ShieldCheck, CheckCircle2, AlertCircle } from 'lucide-vue-next'

const token = ref('')
const files = ref([])
const selectedFiles = ref([])
const loading = ref(false)
const uploading = ref(false)
const error = ref('')
const notice = ref('')
const collection = ref('lambe-kumis')
const altText = ref('')
const page = ref(1)
const pagination = ref(null)
const selectedMediaIds = ref([])
const bufferCaption = ref('')
const sendingToBuffer = ref(false)
const tokenReady = computed(() => token.value.trim().length > 0)

onMounted(() => {
  token.value = sessionStorage.getItem('lk_media_api_token') || ''
  if (token.value) loadFiles()
})

function headers() {
  return { Accept: 'application/json', 'X-LK-Media-Token': token.value }
}

async function loadFiles() {
  if (!tokenReady.value) return
  loading.value = true
  error.value = ''
  try {
    const response = await fetch('/api/v1/media?per_page=30&page=' + page.value, { headers: headers() })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'Gagal memuat Media Library.')
    files.value = result.data || []
    pagination.value = result
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function saveToken() {
  sessionStorage.setItem('lk_media_api_token', token.value.trim())
  notice.value = 'Token aktif untuk sesi browser ini.'
  loadFiles()
}

function onSelect(event) {
  selectedFiles.value = Array.from(event.target.files || [])
}

async function uploadFiles() {
  if (!selectedFiles.value.length || !tokenReady.value) return
  uploading.value = true
  error.value = ''
  notice.value = ''
  const failed = []
  for (const file of selectedFiles.value) {
    const form = new FormData()
    form.append('file', file)
    form.append('collection', collection.value)
    if (altText.value.trim()) form.append('alt_text', altText.value.trim())
    try {
      const response = await fetch('/api/v1/media', { method: 'POST', headers: headers(), body: form })
      const result = await response.json()
      if (!response.ok) throw new Error(result.message || 'Upload gagal')
    } catch (e) {
      failed.push(file.name + ': ' + e.message)
    }
  }
  selectedFiles.value = []
  const input = document.querySelector('#lk-media-upload')
  if (input) input.value = ''
  notice.value = failed.length ? 'Sebagian file berhasil diunggah.' : 'Semua file berhasil disimpan di LK Media Storage.'
  if (failed.length) error.value = failed.join(' | ')
  await loadFiles()
  uploading.value = false
}

function selectedPosition(id) {
  const index = selectedMediaIds.value.indexOf(id)
  return index === -1 ? 0 : index + 1
}

function toggleSlide(file) {
  const index = selectedMediaIds.value.indexOf(file.id)
  if (index >= 0) selectedMediaIds.value.splice(index, 1)
  else if (selectedMediaIds.value.length < 10) selectedMediaIds.value.push(file.id)
  else error.value = 'Carousel Instagram maksimal 10 slide.'
}

async function sendBufferDraft() {
  if (selectedMediaIds.value.length < 2 || !bufferCaption.value.trim()) return
  sendingToBuffer.value = true
  error.value = ''
  notice.value = ''
  try {
    const response = await fetch('/api/v1/media/buffer-draft', {
      method: 'POST',
      headers: { ...headers(), 'Content-Type': 'application/json' },
      body: JSON.stringify({ media_ids: selectedMediaIds.value, text: bufferCaption.value.trim() })
    })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'Gagal mengirim draft ke Buffer.')
    notice.value = result.message + ' ID: ' + result.data.buffer_post_id
    selectedMediaIds.value = []
    bufferCaption.value = ''
  } catch (e) {
    error.value = e.message
  } finally {
    sendingToBuffer.value = false
  }
}

async function copyUrl(url) {
  await navigator.clipboard.writeText(url)
  notice.value = 'URL gambar berhasil disalin.'
}

async function deleteFile(file) {
  if (!confirm('Hapus file ' + file.name + '? URL publiknya tidak akan bisa digunakan lagi.')) return
  try {
    const response = await fetch('/api/v1/media/' + file.id, { method: 'DELETE', headers: headers() })
    const result = await response.json()
    if (!response.ok) throw new Error(result.message || 'Gagal menghapus file.')
    notice.value = 'File berhasil dihapus.'
    await loadFiles()
  } catch (e) {
    error.value = e.message
  }
}
</script>

<template>
  <div class="media-workspace">
    <div class="media-heading">
      <div>
        <div class="media-eyebrow">PRODUKSI / ASSET MANAGEMENT</div>
        <h1>Media <span>Library.</span></h1>
        <p>Simpan gambar carousel dan video Reels di server LK agar dapat diambil Buffer melalui URL publik.</p>
      </div>
      <button class="media-refresh" :disabled="loading" @click="loadFiles"><RefreshCw :size="16"/> Refresh</button>
    </div>

    <div class="media-info">
      <div class="media-info-icon"><ShieldCheck :size="20"/></div>
      <div><b>Penyimpanan milik sendiri</b><p>File disimpan pada Laravel public disk. Token API hanya disimpan selama sesi browser dan URL media dapat dibaca Buffer tanpa token.</p></div>
    </div>

    <section class="media-panel">
      <div class="media-panel-title"><div><h2>Koneksi API Media</h2><p>Masukkan token LK_MEDIA_API_TOKEN yang dikonfigurasi administrator server.</p></div><span class="media-lock">PROTECTED</span></div>
      <div class="media-token-row">
        <input v-model="token" type="password" autocomplete="off" placeholder="LK Media API Token"/>
        <button @click="saveToken" :disabled="!tokenReady">Simpan sesi</button>
      </div>
    </section>

    <section v-if="tokenReady" class="media-panel">
      <div class="media-panel-title"><div><h2>Upload media</h2><p>Unggah beberapa gambar carousel sekaligus. Format JPG, PNG, WEBP · maksimal 15 MB per file.</p></div><UploadCloud :size="21"/></div>
      <label class="media-dropzone" for="lk-media-upload">
        <UploadCloud :size="30"/>
        <b>Pilih gambar untuk diunggah</b>
        <span>{{ selectedFiles.length ? selectedFiles.length + ' file dipilih' : 'Pilih beberapa file sekaligus' }}</span>
        <input id="lk-media-upload" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" multiple @change="onSelect"/>
      </label>
      <div class="media-upload-options">
        <label>Nama koleksi<input v-model="collection" maxlength="80" placeholder="lambe-kumis"/></label>
        <label>Alt text (opsional)<input v-model="altText" maxlength="500" placeholder="Deskripsi gambar untuk aksesibilitas"/></label>
        <button class="media-upload-button" :disabled="uploading || !selectedFiles.length" @click="uploadFiles"><UploadCloud :size="16"/>{{ uploading ? 'Mengunggah...' : 'Upload ke LK Storage' }}</button>
      </div>
    </section>

    <div v-if="notice" class="media-notice"><CheckCircle2 :size="16"/>{{ notice }}</div>
    <div v-if="error" class="media-error"><AlertCircle :size="16"/>{{ error }}</div>

    <section v-if="tokenReady" class="media-panel">
      <div class="media-panel-title"><div><h2>File tersimpan</h2><p>URL langsung ini yang akan digunakan Buffer untuk mengambil gambar carousel.</p></div><span class="media-count">{{ files.length }} file</span></div>
      <div v-if="loading" class="media-empty">Memuat file...</div>
      <div v-else-if="!files.length" class="media-empty"><ImageIcon :size="28"/><b>Belum ada media tersimpan</b><span>Unggah gambar pertama untuk memulai.</span></div>
      <div v-else class="media-grid">
        <article v-for="file in files" :key="file.id" class="media-file">
          <img :src="file.url" :alt="file.alt_text || file.name"/>
          <div class="media-file-body">
            <b :title="file.name">{{ file.name }}</b>
            <small>{{ file.width }} × {{ file.height }} · {{ (file.size_bytes / 1024 / 1024).toFixed(2) }} MB</small>
            <div class="media-file-actions">
              <button :class="{ selected: selectedPosition(file.id) > 0 }" @click="toggleSlide(file)">
                <CheckCircle2 :size="14"/> {{ selectedPosition(file.id) ? 'Slide ' + selectedPosition(file.id) : 'Pilih slide' }}
              </button>
              <button @click="copyUrl(file.url)"><Copy :size="14"/> Salin URL</button>
              <a :href="file.url" target="_blank" rel="noopener"><ExternalLink :size="14"/> Buka</a>
              <button class="danger" @click="deleteFile(file)"><Trash2 :size="14"/></button>
            </div>
          </div>
        </article>
      </div>
      <div v-if="files.length" class="buffer-draft-panel">
        <div class="buffer-draft-heading">
          <div><h3>Kirim carousel ke Buffer</h3><p>Pilih 2–10 gambar. Urutan slide mengikuti urutan saat Abang Bos memilih gambar.</p></div>
          <span>{{ selectedMediaIds.length }}/10 slide</span>
        </div>
        <textarea v-model="bufferCaption" maxlength="2200" rows="4" placeholder="Tulis caption Instagram yang sudah disetujui..."></textarea>
        <div class="buffer-draft-footer">
          <small>Konten dikirim sebagai <b>Draft</b> di Buffer. Tidak akan dipublikasikan otomatis.</small>
          <button class="buffer-draft-button" :disabled="sendingToBuffer || selectedMediaIds.length < 2 || !bufferCaption.trim()" @click="sendBufferDraft">
            {{ sendingToBuffer ? 'Mengirim draft...' : 'Kirim sebagai Draft Buffer' }}
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<style scoped>
.media-workspace{display:grid;gap:20px;color:#f5f5f5}.media-heading{display:flex;justify-content:space-between;align-items:end;gap:16px}.media-eyebrow{font-size:10px;letter-spacing:2px;color:#f5c400;font-weight:800}.media-heading h1{font-size:34px;letter-spacing:-1.5px;margin:8px 0}.media-heading h1 span{color:#f5c400}.media-heading p,.media-panel-title p{color:#999;font-size:13px;margin:0;line-height:1.6}.media-refresh,.media-token-row button,.media-upload-button{display:flex;align-items:center;gap:8px;border:1px solid #393939;border-radius:10px;padding:10px 14px;background:#1b1b1b;color:#fff;font-weight:700;cursor:pointer}.media-refresh:disabled,.media-upload-button:disabled{opacity:.5;cursor:not-allowed}.media-info{display:flex;gap:14px;padding:17px;border:1px solid #574a12;background:linear-gradient(110deg,#211d0d,#171717);border-radius:14px}.media-info-icon{color:#f5c400}.media-info b{font-size:14px}.media-info p{font-size:12px;color:#aaa;margin:5px 0 0;line-height:1.6}.media-panel{background:#151515;border:1px solid #292929;border-radius:15px;padding:20px}.media-panel-title{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px}.media-panel-title h2{font-size:17px;margin:0 0 5px}.media-lock,.media-count{font-size:10px;letter-spacing:1px;color:#f5c400;border:1px solid #51440e;border-radius:30px;padding:6px 9px}.media-token-row{display:flex;gap:10px}.media-token-row input,.media-upload-options input{width:100%;background:#0d0d0d;border:1px solid #333;border-radius:9px;color:#fff;padding:11px 12px;outline:none}.media-dropzone{min-height:145px;border:1px dashed #655515;background:#17160f;border-radius:12px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;color:#f5c400;cursor:pointer}.media-dropzone b{color:#fff;font-size:14px}.media-dropzone span{font-size:12px;color:#999}.media-dropzone input{display:none}.media-upload-options{display:grid;grid-template-columns:1fr 1fr auto;gap:12px;align-items:end;margin-top:15px}.media-upload-options label{display:grid;gap:7px;font-size:11px;color:#aaa}.media-upload-button{background:#f5c400;border-color:#f5c400;color:#111;white-space:nowrap}.media-notice,.media-error{display:flex;gap:9px;align-items:center;border-radius:10px;padding:12px 14px;font-size:12px}.media-notice{background:#102419;color:#7be0a0}.media-error{background:#2a1414;color:#ff9696}.media-empty{min-height:150px;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:9px;color:#777;font-size:12px}.media-empty b{color:#ddd}.media-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.media-file{border:1px solid #2c2c2c;border-radius:12px;overflow:hidden;background:#101010;min-width:0}.media-file img{width:100%;aspect-ratio:4/5;object-fit:cover;display:block;background:#222}.media-file-body{padding:11px;display:grid;gap:6px}.media-file-body b{font-size:12px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.media-file-body small{font-size:10px;color:#888}.media-file-actions{display:flex;gap:8px;align-items:center;margin-top:5px}.media-file-actions button,.media-file-actions a{display:inline-flex;align-items:center;gap:5px;background:#202020;color:#ddd;border:0;border-radius:7px;padding:7px 8px;font-size:10px;text-decoration:none;cursor:pointer}.media-file-actions .danger{margin-left:auto;color:#ff8b8b}.media-file-actions button:first-child{color:#f5c400}.media-file-actions button.selected{background:#3a310b;color:#ffe36b;border:1px solid #806b12}.buffer-draft-panel{margin-top:20px;padding:16px;border:1px solid #51440e;border-radius:12px;background:#19170e;display:grid;gap:12px}.buffer-draft-heading{display:flex;justify-content:space-between;gap:12px;align-items:start}.buffer-draft-heading h3{font-size:15px;margin:0 0 5px}.buffer-draft-heading p,.buffer-draft-heading span{font-size:11px;color:#aaa;margin:0}.buffer-draft-heading span{color:#f5c400;white-space:nowrap}.buffer-draft-panel textarea{width:100%;resize:vertical;background:#0d0d0d;border:1px solid #383838;border-radius:9px;color:#fff;padding:12px;font:inherit;font-size:13px}.buffer-draft-footer{display:flex;align-items:center;justify-content:space-between;gap:12px}.buffer-draft-footer small{font-size:11px;color:#999}.buffer-draft-button{border:1px solid #f5c400;border-radius:9px;padding:10px 14px;background:#f5c400;color:#111;font-weight:800;cursor:pointer;white-space:nowrap}.buffer-draft-button:disabled{opacity:.45;cursor:not-allowed}@media(max-width:900px){.media-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.media-upload-options{grid-template-columns:1fr 1fr}.media-upload-button{grid-column:1/-1;justify-content:center}}@media(max-width:560px){.media-heading{align-items:start;flex-direction:column}.media-grid{grid-template-columns:1fr 1fr}.media-panel{padding:14px}.media-upload-options{grid-template-columns:1fr}.media-upload-button{grid-column:auto}.media-token-row{flex-direction:column}}
</style>
