<script setup>
import { computed, onMounted, ref } from 'vue'
import { filterTasks } from '../lib/tasks'

const tasks = ref([])
const status = ref('all')
const loading = ref(true)
const error = ref('')
const visibleTasks = computed(() => filterTasks(tasks.value, status.value))
const filters = [
  { value: 'all', label: 'Semua' },
  { value: 'pending', label: 'Belum selesai' },
  { value: 'completed', label: 'Selesai' },
]

async function loadTasks() {
  loading.value = true
  error.value = ''

  try {
    const apiUrl = import.meta.env.VITE_API_URL?.trim()
    if (!apiUrl) {
      throw new Error('Alamat API belum dikonfigurasi. Isi VITE_API_URL dan jalankan ulang frontend.')
    }

    const response = await fetch(apiUrl.replace(/\/+$/, '') + '/tugas', {
      headers: { Accept: 'application/json' },
    })

    if (!response.ok) {
      throw new Error('Gagal memuat tugas. Server mengembalikan HTTP ' + response.status + '.')
    }

    const data = await response.json()
    if (!Array.isArray(data)) {
      throw new Error('Format data tugas dari server tidak sesuai.')
    }
    tasks.value = data
  } catch (cause) {
    error.value = cause instanceof TypeError
      ? 'API belum dapat diakses. Periksa koneksi dan pastikan server Laravel berjalan.'
      : cause.message
  } finally {
    loading.value = false
  }
}

onMounted(loadTasks)
</script>

<template>
  <section>
    <div class="page-heading">
      <h1>Daftar tugas</h1>
      <span
        v-if="!loading && !error"
        class="task-count"
      >
        {{ visibleTasks.length }} tugas
      </span>
    </div>
    <div
      class="filters"
      role="group"
      aria-label="Filter status tugas"
    >
      <button
        v-for="filter in filters"
        :key="filter.value"
        type="button"
        :aria-pressed="status === filter.value"
        @click="status = filter.value"
      >
        {{ filter.label }}
      </button>
    </div>

    <p
      v-if="loading"
      class="message"
      role="status"
    >
      Memuat tugas…
    </p>
    <div
      v-else-if="error"
      class="error-state"
      role="alert"
    >
      <p>{{ error }}</p>
      <button
        type="button"
        class="button"
        @click="loadTasks"
      >
        Coba lagi
      </button>
    </div>
    <ul
      v-else
      class="task-list"
      aria-label="Daftar tugas"
    >
      <li
        v-for="task in visibleTasks"
        :key="task.id"
        class="task"
      >
        <span class="task-title">{{ task.title }}</span>
        <span
          class="status"
          :class="{ completed: task.is_completed }"
        >
          {{ task.is_completed ? 'Selesai' : 'Belum selesai' }}
        </span>
      </li>
      <li
        v-if="!visibleTasks.length"
        class="message"
      >
        {{ tasks.length ? 'Tidak ada tugas dengan status ini.' : 'Belum ada tugas.' }}
      </li>
    </ul>
  </section>
</template>
