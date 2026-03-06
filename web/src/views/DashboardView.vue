<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { getFiles, uploadFiles, downloadFile, deleteFile, logout as apiLogout } from '../api'
import { clearAuth } from '../stores/auth'
import authState from '../stores/auth'

interface FileRecord {
  id: number
  original_name: string
  mime_type: string
  size: number
  created_at: string
}

interface Meta {
  current_page: number
  last_page: number
  per_page: number
  total: number
}

const router = useRouter()

const files = ref<FileRecord[]>([])
const meta = ref<Meta>({ current_page: 1, last_page: 1, per_page: 10, total: 0 })
const search = ref('')
const loadingFiles = ref(false)

const selectedFiles = ref<File[]>([])
const uploading = ref(false)
const uploadError = ref('')

const fileToDelete = ref<FileRecord | null>(null)
const deleting = ref(false)

const fileInput = ref<HTMLInputElement | null>(null)

let searchTimer: ReturnType<typeof setTimeout>

async function fetchFiles(page = 1) {
  loadingFiles.value = true
  try {
    const { data } = await getFiles({ page, search: search.value || undefined })
    files.value = data.data
    meta.value = data.meta
  } finally {
    loadingFiles.value = false
  }
}

function onSearchInput() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => fetchFiles(1), 350)
}

function goToPage(page: number) {
  if (page < 1 || page > meta.value.last_page) return
  fetchFiles(page)
}

function triggerFileInput() {
  fileInput.value?.click()
}

function handleFileSelect(e: Event) {
  const input = e.target as HTMLInputElement
  addFiles(Array.from(input.files ?? []))
  input.value = ''
}

function handleDrop(e: DragEvent) {
  addFiles(Array.from(e.dataTransfer?.files ?? []))
}

function addFiles(incoming: File[]) {
  uploadError.value = ''
  const merged = [...selectedFiles.value, ...incoming]
  if (merged.length > 5) {
    uploadError.value = 'You can upload at most 5 files at once.'
    return
  }
  selectedFiles.value = merged
}

function removeSelected(index: number) {
  selectedFiles.value.splice(index, 1)
}

async function upload() {
  if (!selectedFiles.value.length) return
  uploading.value = true
  uploadError.value = ''
  try {
    await uploadFiles(selectedFiles.value)
    selectedFiles.value = []
    fetchFiles(1)
  } catch (e: any) {
    const errors = e.response?.data?.errors
    uploadError.value = errors
      ? Object.values(errors).flat().join(' ')
      : (e.response?.data?.message ?? 'Upload failed.')
  } finally {
    uploading.value = false
  }
}

async function download(file: FileRecord) {
  const { data } = await downloadFile(file.id)
  const url = URL.createObjectURL(data)
  const a = document.createElement('a')
  a.href = url
  a.download = file.original_name
  a.click()
  URL.revokeObjectURL(url)
}

function confirmDelete(file: FileRecord) {
  fileToDelete.value = file
}

async function doDelete() {
  if (!fileToDelete.value) return
  deleting.value = true
  try {
    await deleteFile(fileToDelete.value.id)
    fileToDelete.value = null
    fetchFiles(meta.value.current_page)
  } finally {
    deleting.value = false
  }
}

async function handleLogout() {
  try { await apiLogout() } catch {}
  clearAuth()
  router.push('/login')
}

function formatSize(bytes: number): string {
  if (bytes < 1024) return `${bytes} B`
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`
  return `${(bytes / (1024 * 1024)).toFixed(1)} MB`
}

function formatType(mime: string): string {
  const map: Record<string, string> = {
    'application/pdf': 'PDF',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document': 'DOCX',
    'application/vnd.oasis.opendocument.text': 'ODT',
    'image/png': 'PNG',
    'image/jpeg': 'JPG',
  }
  return map[mime] ?? mime.split('/').pop()?.toUpperCase() ?? mime
}

function formatDate(iso: string): string {
  return new Date(iso).toLocaleDateString(undefined, { year: 'numeric', month: 'short', day: 'numeric' })
}

onMounted(() => fetchFiles())
</script>

<template>
  <div class="min-h-screen bg-zinc-950 text-zinc-100 flex flex-col">
    <header class="flex items-center justify-between px-6 py-4 bg-zinc-900 border-b border-zinc-800">
      <span class="font-bold text-lg">File Manager</span>
      <div class="flex items-center gap-3 text-sm text-zinc-400">
        <span>{{ authState.user?.name ?? 'Account' }}</span>
        <button
          class="border border-zinc-700 hover:border-indigo-500 px-3 py-1.5 rounded-lg text-zinc-300 text-sm transition-colors cursor-pointer"
          @click="handleLogout"
        >
          Logout
        </button>
      </div>
    </header>

    <main class="flex-1 flex flex-col gap-6 p-6 max-w-4xl w-full mx-auto">
      <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 flex flex-col gap-4">
        <h2 class="font-semibold text-base">Upload Files</h2>

        <div
          class="border-2 border-dashed border-zinc-700 hover:border-indigo-500 rounded-xl p-10 text-center cursor-pointer transition-colors hover:bg-indigo-500/5"
          @dragover.prevent
          @drop.prevent="handleDrop"
          @click="triggerFileInput"
        >
          <input
            ref="fileInput"
            type="file"
            multiple
            accept=".pdf,.docx,.png,.jpg,.jpeg,.odt"
            class="hidden"
            @change="handleFileSelect"
          />
          <p class="text-sm text-zinc-300 mb-1">
            Drop files here or <span class="text-indigo-400">browse</span>
          </p>
          <p class="text-xs text-zinc-600">PDF, DOCX, PNG, JPG, ODT &bull; Max 5 files</p>
        </div>

        <div v-if="selectedFiles.length > 0" class="flex flex-wrap gap-2">
          <div
            v-for="(f, i) in selectedFiles"
            :key="i"
            class="flex items-center gap-2 bg-zinc-800 rounded-lg px-3 py-1.5 text-xs max-w-52"
          >
            <span class="truncate">{{ f.name }}</span>
            <button
              class="text-zinc-500 hover:text-red-400 text-base leading-none cursor-pointer"
              @click.stop="removeSelected(i)"
            >
              ×
            </button>
          </div>
        </div>

        <p v-if="uploadError" class="text-red-400 text-sm">{{ uploadError }}</p>

        <button
          v-if="selectedFiles.length > 0"
          :disabled="uploading"
          class="self-start bg-indigo-600 hover:bg-indigo-500 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium px-4 py-2 rounded-lg transition-colors cursor-pointer"
          @click="upload"
        >
          {{ uploading ? 'Uploading…' : `Upload ${selectedFiles.length} file${selectedFiles.length > 1 ? 's' : ''}` }}
        </button>
      </div>

      <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-6 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-4 flex-wrap">
          <h2 class="font-semibold text-base">
            My Files
            <span class="inline-block bg-zinc-800 text-zinc-400 text-xs font-normal rounded-full px-2 py-0.5 ml-1">
              {{ meta.total }}
            </span>
          </h2>
          <input
            v-model="search"
            type="search"
            placeholder="Search by name…"
            class="bg-zinc-950 border border-zinc-700 rounded-lg px-3 py-2 text-sm text-zinc-100 outline-none focus:border-indigo-500 transition-colors w-52 placeholder:text-zinc-600"
            @input="onSearchInput"
          />
        </div>

        <div v-if="loadingFiles" class="text-zinc-500 text-sm">Loading…</div>

        <table v-else-if="files.length > 0" class="w-full text-sm">
          <thead>
            <tr>
              <th class="text-left px-3 py-2 text-zinc-500 font-medium border-b border-zinc-800">Name</th>
              <th class="text-left px-3 py-2 text-zinc-500 font-medium border-b border-zinc-800">Type</th>
              <th class="text-left px-3 py-2 text-zinc-500 font-medium border-b border-zinc-800">Size</th>
              <th class="text-left px-3 py-2 text-zinc-500 font-medium border-b border-zinc-800">Uploaded</th>
              <th class="text-left px-3 py-2 text-zinc-500 font-medium border-b border-zinc-800">Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="file in files" :key="file.id" class="hover:bg-zinc-800/30">
              <td class="px-3 py-3 border-b border-zinc-800/50 max-w-60 truncate" :title="file.original_name">
                {{ file.original_name }}
              </td>
              <td class="px-3 py-3 border-b border-zinc-800/50">{{ formatType(file.mime_type) }}</td>
              <td class="px-3 py-3 border-b border-zinc-800/50">{{ formatSize(file.size) }}</td>
              <td class="px-3 py-3 border-b border-zinc-800/50">{{ formatDate(file.created_at) }}</td>
              <td class="px-3 py-3 border-b border-zinc-800/50">
                <div class="flex gap-1">
                  <button
                    title="Download"
                    class="bg-zinc-800 hover:bg-zinc-700 rounded-md px-2.5 py-1 transition-colors cursor-pointer"
                    @click="download(file)"
                  >
                    ↓
                  </button>
                  <button
                    title="Delete"
                    class="bg-zinc-800 hover:bg-red-950 hover:text-red-400 rounded-md px-2.5 py-1 transition-colors cursor-pointer"
                    @click="confirmDelete(file)"
                  >
                    ×
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <p v-else class="text-zinc-600 text-sm">No files found.</p>

        <div v-if="meta.last_page > 1" class="flex items-center justify-center gap-4 text-sm">
          <button
            :disabled="meta.current_page === 1"
            class="bg-zinc-800 hover:bg-indigo-600 disabled:opacity-40 disabled:cursor-not-allowed rounded-md w-8 h-8 flex items-center justify-center transition-colors cursor-pointer"
            @click="goToPage(meta.current_page - 1)"
          >
            ←
          </button>
          <span class="text-zinc-400">Page {{ meta.current_page }} of {{ meta.last_page }}</span>
          <button
            :disabled="meta.current_page === meta.last_page"
            class="bg-zinc-800 hover:bg-indigo-600 disabled:opacity-40 disabled:cursor-not-allowed rounded-md w-8 h-8 flex items-center justify-center transition-colors cursor-pointer"
            @click="goToPage(meta.current_page + 1)"
          >
            →
          </button>
        </div>
      </div>
    </main>

    <div
      v-if="fileToDelete"
      class="fixed inset-0 bg-black/60 flex items-center justify-center z-50"
      @click.self="fileToDelete = null"
    >
      <div class="bg-zinc-900 border border-zinc-800 rounded-2xl p-8 w-full max-w-sm">
        <h3 class="font-semibold text-lg mb-2">Delete File</h3>
        <p class="text-zinc-400 text-sm">
          Are you sure you want to delete <strong class="text-zinc-200">{{ fileToDelete.original_name }}</strong>?
        </p>
        <div class="flex justify-end gap-3 mt-6">
          <button
            class="border border-zinc-700 hover:border-zinc-500 px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer"
            @click="fileToDelete = null"
          >
            Cancel
          </button>
          <button
            :disabled="deleting"
            class="bg-red-700 hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed text-white px-4 py-2 rounded-lg text-sm transition-colors cursor-pointer"
            @click="doDelete"
          >
            {{ deleting ? 'Deleting…' : 'Delete' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
