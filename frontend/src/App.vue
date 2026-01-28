<script setup>
import { computed, onMounted, reactive, ref } from 'vue'

const assets = ref([])
const pagination = ref({
  current_page: 1,
  last_page: 1,
  per_page: 15,
  total: 0,
})

const categories = ref([])
const locations = ref([])

const filters = reactive({
  search: '',
  category_id: '',
  location_id: '',
  status: '',
  page: 1,
})

const statuses = [
  { value: 'available', label: 'Available' },
  { value: 'in_use', label: 'In Use' },
  { value: 'maintenance', label: 'Maintenance' },
  { value: 'retired', label: 'Retired' },
]

const loading = ref(false)
const error = ref('')
const formError = ref('')
const validationErrors = ref({})

const isFormOpen = ref(false)
const isEditing = ref(false)

const currentAsset = ref(createEmptyAsset())
const selectedAsset = ref(null)

const isSubmitting = ref(false)

const hasNextPage = computed(() => pagination.value.current_page < pagination.value.last_page)
const hasPrevPage = computed(() => pagination.value.current_page > 1)

function createEmptyAsset() {
  return {
    id: null,
    name: '',
    code: '',
    asset_category_id: '',
    location_id: '',
    status: 'available',
    purchase_date: '',
    purchase_price: '',
    notes: '',
  }
}

async function fetchJson(url, options = {}) {
  const response = await fetch(url, {
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
    },
    ...options,
  })

  const contentType = response.headers.get('Content-Type') || ''
  const hasJson = contentType.includes('application/json')
  const data = hasJson ? await response.json() : null

  if (!response.ok) {
    const message = data && data.message ? data.message : 'Request failed'
    const errors = data && data.errors ? data.errors : null
    const errorObject = new Error(message)
    errorObject.status = response.status
    errorObject.errors = errors
    throw errorObject
  }

  return data
}

async function loadCategories() {
  const data = await fetchJson('/api/asset-categories')
  categories.value = data.data || []
}

async function loadLocations() {
  const data = await fetchJson('/api/locations')
  locations.value = data.data || []
}

function buildQuery(params) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      query.append(key, value)
    }
  })

  const queryString = query.toString()
  return queryString ? `?${queryString}` : ''
}

async function loadAssets(page = 1) {
  loading.value = true
  error.value = ''

  try {
    filters.page = page

    const query = buildQuery({
      search: filters.search,
      category_id: filters.category_id,
      location_id: filters.location_id,
      status: filters.status,
      page,
    })

    const data = await fetchJson(`/api/assets${query}`)

    assets.value = data.data || []
    pagination.value = data.meta || pagination.value
  } catch (e) {
    error.value = e.message || 'Gagal memuat data asset'
  } finally {
    loading.value = false
  }
}

async function loadAssetDetail(id) {
  try {
    const data = await fetchJson(`/api/assets/${id}`)
    selectedAsset.value = data.data || null
  } catch (e) {
    error.value = e.message || 'Gagal memuat detail asset'
  }
}

function openCreateForm() {
  formError.value = ''
  validationErrors.value = {}
  isEditing.value = false
  currentAsset.value = createEmptyAsset()
  isFormOpen.value = true
}

function openEditForm(asset) {
  formError.value = ''
  validationErrors.value = {}
  isEditing.value = true
  currentAsset.value = {
    id: asset.id,
    name: asset.name,
    code: asset.code,
    asset_category_id: asset.category ? asset.category.id : '',
    location_id: asset.location ? asset.location.id : '',
    status: asset.status,
    purchase_date: asset.purchase_date || '',
    purchase_price: asset.purchase_price || '',
    notes: asset.notes || '',
  }
  isFormOpen.value = true
}

function closeForm() {
  isFormOpen.value = false
}

function resetFormErrors() {
  formError.value = ''
  validationErrors.value = {}
}

function validateForm() {
  resetFormErrors()

  const data = currentAsset.value
  const errors = {}

  if (!data.name) {
    errors.name = ['Nama wajib diisi']
  }
  if (!data.code) {
    errors.code = ['Kode wajib diisi']
  }
  if (!data.asset_category_id) {
    errors.asset_category_id = ['Kategori wajib dipilih']
  }
  if (!data.location_id) {
    errors.location_id = ['Lokasi wajib dipilih']
  }
  if (!data.status) {
    errors.status = ['Status wajib dipilih']
  }

  if (Object.keys(errors).length > 0) {
    validationErrors.value = errors
    formError.value = 'Periksa kembali input yang wajib diisi'
    return false
  }

  return true
}

async function submitForm() {
  if (!validateForm()) {
    return
  }

  isSubmitting.value = true
  resetFormErrors()

  try {
    const payload = {
      name: currentAsset.value.name,
      code: currentAsset.value.code,
      asset_category_id: currentAsset.value.asset_category_id,
      location_id: currentAsset.value.location_id,
      status: currentAsset.value.status,
      purchase_date: currentAsset.value.purchase_date || null,
      purchase_price: currentAsset.value.purchase_price || null,
      notes: currentAsset.value.notes || null,
    }

    let data

    if (isEditing.value && currentAsset.value.id) {
      data = await fetchJson(`/api/assets/${currentAsset.value.id}`, {
        method: 'PUT',
        body: JSON.stringify(payload),
      })
    } else {
      data = await fetchJson('/api/assets', {
        method: 'POST',
        body: JSON.stringify(payload),
      })
    }

    await loadAssets(pagination.value.current_page)

    if (data && data.data && data.data.id) {
      await loadAssetDetail(data.data.id)
    }

    isFormOpen.value = false
  } catch (e) {
    formError.value = e.message || 'Gagal menyimpan asset'
    if (e.errors) {
      validationErrors.value = e.errors
    }
  } finally {
    isSubmitting.value = false
  }
}

async function deleteAsset(asset) {
  const confirmed = window.confirm(`Hapus asset "${asset.name}"?`)
  if (!confirmed) {
    return
  }

  try {
    await fetchJson(`/api/assets/${asset.id}`, {
      method: 'DELETE',
    })

    await loadAssets(pagination.value.current_page)

    if (selectedAsset.value && selectedAsset.value.id === asset.id) {
      selectedAsset.value = null
    }
  } catch (e) {
    error.value = e.message || 'Gagal menghapus asset'
  }
}

function handleSearchSubmit() {
  loadAssets(1)
}

function changePage(page) {
  if (page < 1 || page > pagination.value.last_page) {
    return
  }
  loadAssets(page)
}

function formatCurrency(value) {
  if (value === null || value === undefined || value === '') {
    return '-'
  }
  const number = Number(value)
  if (Number.isNaN(number)) {
    return value
  }
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(number)
}

function formatDate(value) {
  if (!value) {
    return '-'
  }
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) {
    return value
  }
  return date.toLocaleDateString('id-ID')
}

function statusLabel(value) {
  const item = statuses.find((s) => s.value === value)
  return item ? item.label : value
}

function statusClass(value) {
  if (value === 'available') {
    return 'bg-green-100 text-green-800'
  }
  if (value === 'in_use') {
    return 'bg-blue-100 text-blue-800'
  }
  if (value === 'maintenance') {
    return 'bg-yellow-100 text-yellow-800'
  }
  if (value === 'retired') {
    return 'bg-gray-200 text-gray-800'
  }
  return 'bg-slate-100 text-slate-800'
}

onMounted(async () => {
  try {
    await Promise.all([loadCategories(), loadLocations()])
    await loadAssets(1)
  } catch (e) {
    error.value = e.message || 'Gagal inisialisasi aplikasi'
  }
})
</script>

<template>
  <div class="flex min-h-screen flex-col">
    <header class="border-b bg-white">
      <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4">
        <div>
          <h1 class="text-xl font-semibold text-slate-900">
            ABG Asset Management
          </h1>
          <p class="text-sm text-slate-500">
            Kelola kategori, lokasi, dan aset operasional internal.
          </p>
        </div>
      </div>
    </header>

    <main class="mx-auto flex w-full max-w-6xl flex-1 gap-6 px-4 py-6">
      <section class="flex-1 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <form class="flex flex-1 flex-wrap items-center gap-2" @submit.prevent="handleSearchSubmit">
            <input
              v-model="filters.search"
              type="text"
              placeholder="Cari nama atau kode asset"
              class="w-full flex-1 rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:max-w-xs"
            />

            <select
              v-model="filters.category_id"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:w-40"
            >
              <option value="">
                Semua Kategori
              </option>
              <option
                v-for="category in categories"
                :key="category.id"
                :value="category.id"
              >
                {{ category.name }}
              </option>
            </select>

            <select
              v-model="filters.location_id"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:w-40"
            >
              <option value="">
                Semua Lokasi
              </option>
              <option
                v-for="location in locations"
                :key="location.id"
                :value="location.id"
              >
                {{ location.name }}
              </option>
            </select>

            <select
              v-model="filters.status"
              class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 sm:w-40"
            >
              <option value="">
                Semua Status
              </option>
              <option
                v-for="status in statuses"
                :key="status.value"
                :value="status.value"
              >
                {{ status.label }}
              </option>
            </select>

            <button
              type="submit"
              class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2"
            >
              Terapkan
            </button>
          </form>

          <button
            type="button"
            class="inline-flex items-center rounded-md bg-emerald-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
            @click="openCreateForm"
          >
            Tambah Asset
          </button>
        </div>

        <div v-if="error" class="rounded-md bg-red-50 px-3 py-2 text-sm text-red-700">
          {{ error }}
        </div>

        <div class="overflow-hidden rounded-md border border-slate-200 bg-white shadow-sm">
          <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
              <tr>
                <th class="px-3 py-2 text-left font-medium text-slate-600">
                  Kode
                </th>
                <th class="px-3 py-2 text-left font-medium text-slate-600">
                  Nama
                </th>
                <th class="px-3 py-2 text-left font-medium text-slate-600">
                  Kategori
                </th>
                <th class="px-3 py-2 text-left font-medium text-slate-600">
                  Lokasi
                </th>
                <th class="px-3 py-2 text-left font-medium text-slate-600">
                  Status
                </th>
                <th class="px-3 py-2 text-right font-medium text-slate-600">
                  Aksi
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="loading">
                <td colspan="6" class="px-3 py-6 text-center text-slate-500">
                  Memuat data...
                </td>
              </tr>
              <tr v-else-if="assets.length === 0">
                <td colspan="6" class="px-3 py-6 text-center text-slate-500">
                  Belum ada data asset.
                </td>
              </tr>
              <tr
                v-else
                v-for="asset in assets"
                :key="asset.id"
                class="hover:bg-slate-50"
              >
                <td class="px-3 py-2 font-mono text-xs text-slate-700">
                  {{ asset.code }}
                </td>
                <td class="px-3 py-2 text-slate-900">
                  {{ asset.name }}
                </td>
                <td class="px-3 py-2 text-slate-700">
                  {{ asset.category ? asset.category.name : '-' }}
                </td>
                <td class="px-3 py-2 text-slate-700">
                  {{ asset.location ? asset.location.name : '-' }}
                </td>
                <td class="px-3 py-2">
                  <span
                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="statusClass(asset.status)"
                  >
                    {{ statusLabel(asset.status) }}
                  </span>
                </td>
                <td class="px-3 py-2">
                  <div class="flex justify-end gap-2">
                    <button
                      type="button"
                      class="rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="loadAssetDetail(asset.id)"
                    >
                      Detail
                    </button>
                    <button
                      type="button"
                      class="rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50"
                      @click="openEditForm(asset)"
                    >
                      Edit
                    </button>
                    <button
                      type="button"
                      class="rounded-md border border-red-200 px-2 py-1 text-xs font-medium text-red-700 hover:bg-red-50"
                      @click="deleteAsset(asset)"
                    >
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <div
          v-if="pagination.total > 0"
          class="flex items-center justify-between text-xs text-slate-600"
        >
          <div>
            Menampilkan
            <span class="font-semibold">
              {{ assets.length }}
            </span>
            dari
            <span class="font-semibold">
              {{ pagination.total }}
            </span>
            asset
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              class="rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="!hasPrevPage"
              @click="changePage(pagination.current_page - 1)"
            >
              Sebelumnya
            </button>
            <span>
              Halaman
              <span class="font-semibold">
                {{ pagination.current_page }}
              </span>
              dari
              <span class="font-semibold">
                {{ pagination.last_page }}
              </span>
            </span>
            <button
              type="button"
              class="rounded-md border border-slate-200 px-2 py-1 text-xs font-medium text-slate-700 disabled:cursor-not-allowed disabled:opacity-50"
              :disabled="!hasNextPage"
              @click="changePage(pagination.current_page + 1)"
            >
              Berikutnya
            </button>
          </div>
        </div>
      </section>

      <aside class="w-full max-w-sm space-y-4">
        <section class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="mb-3 text-sm font-semibold text-slate-900">
            {{ isEditing ? 'Edit Asset' : 'Tambah Asset' }}
          </h2>

          <div
            v-if="formError"
            class="mb-3 rounded-md bg-red-50 px-3 py-2 text-xs text-red-700"
          >
            {{ formError }}
          </div>

          <form class="space-y-3" @submit.prevent="submitForm">
            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Nama</label>
              <input
                v-model="currentAsset.name"
                type="text"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              />
              <p
                v-if="validationErrors.name"
                class="text-xs text-red-600"
              >
                {{ validationErrors.name[0] }}
              </p>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Kode</label>
              <input
                v-model="currentAsset.code"
                type="text"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              />
              <p
                v-if="validationErrors.code"
                class="text-xs text-red-600"
              >
                {{ validationErrors.code[0] }}
              </p>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Kategori</label>
              <select
                v-model="currentAsset.asset_category_id"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              >
                <option value="">
                  Pilih kategori
                </option>
                <option
                  v-for="category in categories"
                  :key="category.id"
                  :value="category.id"
                >
                  {{ category.name }}
                </option>
              </select>
              <p
                v-if="validationErrors.asset_category_id"
                class="text-xs text-red-600"
              >
                {{ validationErrors.asset_category_id[0] }}
              </p>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Lokasi</label>
              <select
                v-model="currentAsset.location_id"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              >
                <option value="">
                  Pilih lokasi
                </option>
                <option
                  v-for="location in locations"
                  :key="location.id"
                  :value="location.id"
                >
                  {{ location.name }}
                </option>
              </select>
              <p
                v-if="validationErrors.location_id"
                class="text-xs text-red-600"
              >
                {{ validationErrors.location_id[0] }}
              </p>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Status</label>
              <select
                v-model="currentAsset.status"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              >
                <option
                  v-for="status in statuses"
                  :key="status.value"
                  :value="status.value"
                >
                  {{ status.label }}
                </option>
              </select>
              <p
                v-if="validationErrors.status"
                class="text-xs text-red-600"
              >
                {{ validationErrors.status[0] }}
              </p>
            </div>

            <div class="flex gap-2">
              <div class="flex-1 space-y-1">
                <label class="block text-xs font-medium text-slate-700">Tanggal Beli</label>
                <input
                  v-model="currentAsset.purchase_date"
                  type="date"
                  class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
              </div>
              <div class="flex-1 space-y-1">
                <label class="block text-xs font-medium text-slate-700">Harga Beli</label>
                <input
                  v-model="currentAsset.purchase_price"
                  type="number"
                  min="0"
                  step="1000"
                  class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
                />
                <p
                  v-if="validationErrors.purchase_price"
                  class="text-xs text-red-600"
                >
                  {{ validationErrors.purchase_price[0] }}
                </p>
              </div>
            </div>

            <div class="space-y-1">
              <label class="block text-xs font-medium text-slate-700">Catatan</label>
              <textarea
                v-model="currentAsset.notes"
                rows="3"
                class="w-full rounded-md border border-slate-300 px-3 py-2 text-sm shadow-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500"
              />
              <p
                v-if="validationErrors.notes"
                class="text-xs text-red-600"
              >
                {{ validationErrors.notes[0] }}
              </p>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
              <button
                type="button"
                class="rounded-md border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                @click="closeForm"
              >
                Batal
              </button>
              <button
                type="submit"
                class="inline-flex items-center rounded-md bg-blue-600 px-3 py-1.5 text-xs font-medium text-white shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                :disabled="isSubmitting"
              >
                <span v-if="isSubmitting">
                  Menyimpan...
                </span>
                <span v-else>
                  Simpan
                </span>
              </button>
            </div>
          </form>
        </section>

        <section class="rounded-md border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="mb-3 text-sm font-semibold text-slate-900">
            Detail Asset
          </h2>

          <div v-if="!selectedAsset" class="text-xs text-slate-500">
            Pilih asset pada tabel untuk melihat detail dan riwayat log.
          </div>

          <div v-else class="space-y-3 text-xs text-slate-800">
            <div>
              <div class="font-semibold">
                {{ selectedAsset.name }}
              </div>
              <div class="font-mono text-[11px] text-slate-600">
                {{ selectedAsset.code }}
              </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <div class="text-[11px] text-slate-500">
                  Kategori
                </div>
                <div>
                  {{ selectedAsset.category ? selectedAsset.category.name : '-' }}
                </div>
              </div>
              <div>
                <div class="text-[11px] text-slate-500">
                  Lokasi
                </div>
                <div>
                  {{ selectedAsset.location ? selectedAsset.location.name : '-' }}
                </div>
              </div>
              <div>
                <div class="text-[11px] text-slate-500">
                  Status
                </div>
                <div>
                  <span
                    class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium"
                    :class="statusClass(selectedAsset.status)"
                  >
                    {{ statusLabel(selectedAsset.status) }}
                  </span>
                </div>
              </div>
              <div>
                <div class="text-[11px] text-slate-500">
                  Tanggal Beli
                </div>
                <div>
                  {{ formatDate(selectedAsset.purchase_date) }}
                </div>
              </div>
              <div>
                <div class="text-[11px] text-slate-500">
                  Harga Beli
                </div>
                <div>
                  {{ formatCurrency(selectedAsset.purchase_price) }}
                </div>
              </div>
            </div>

            <div v-if="selectedAsset.notes">
              <div class="text-[11px] text-slate-500">
                Catatan
              </div>
              <div class="whitespace-pre-wrap">
                {{ selectedAsset.notes }}
              </div>
            </div>

            <div>
              <div class="mb-1 text-[11px] font-semibold text-slate-700">
                Riwayat Lokasi / Status
              </div>
              <div
                v-if="!selectedAsset.logs || selectedAsset.logs.length === 0"
                class="text-[11px] text-slate-500"
              >
                Belum ada perubahan lokasi atau status.
              </div>
              <ul
                v-else
                class="space-y-2 text-[11px]"
              >
                <li
                  v-for="log in selectedAsset.logs"
                  :key="log.id"
                  class="rounded-md border border-slate-100 bg-slate-50 px-2 py-1.5"
                >
                  <div class="flex items-center justify-between">
                    <div class="font-medium text-slate-800">
                      {{ log.description || 'Perubahan asset' }}
                    </div>
                    <div class="text-[10px] text-slate-500">
                      {{ formatDate(log.created_at) }}
                    </div>
                  </div>
                  <div class="mt-1 grid grid-cols-2 gap-2">
                    <div v-if="log.from_location || log.to_location">
                      <div class="text-[10px] text-slate-500">
                        Lokasi
                      </div>
                      <div>
                        <span class="font-medium">
                          {{ log.from_location ? log.from_location.name : '-' }}
                        </span>
                        →
                        <span class="font-medium">
                          {{ log.to_location ? log.to_location.name : '-' }}
                        </span>
                      </div>
                    </div>
                    <div v-if="log.from_status || log.to_status">
                      <div class="text-[10px] text-slate-500">
                        Status
                      </div>
                      <div>
                        <span>
                          {{ statusLabel(log.from_status) || '-' }}
                        </span>
                        →
                        <span>
                          {{ statusLabel(log.to_status) || '-' }}
                        </span>
                      </div>
                    </div>
                  </div>
                </li>
              </ul>
            </div>
          </div>
        </section>
      </aside>
    </main>
  </div>
</template>
