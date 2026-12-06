import { describe, expect, it } from 'vitest'
import { filterTasks } from './tasks'

const tasks = [
  { id: 1, title: 'Siapkan proyek', is_completed: true },
  { id: 2, title: 'Periksa hasil CI', is_completed: false },
  { id: 3, title: 'Kumpulkan bukti', is_completed: false },
]

describe('filterTasks', () => {
  it('menampilkan semua tugas pada filter semua', () => {
    expect(filterTasks(tasks, 'all')).toEqual(tasks)
  })

  it('hanya menampilkan tugas selesai', () => {
    expect(filterTasks(tasks, 'completed')).toEqual([tasks[0]])
  })

  it('hanya menampilkan tugas yang belum selesai', () => {
    expect(filterTasks(tasks, 'pending')).toEqual([tasks[1], tasks[2]])
  })

  it('menangani daftar kosong', () => {
    expect(filterTasks([], 'completed')).toEqual([])
  })

  it('mengembalikan daftar kosong jika tidak ada status yang cocok', () => {
    expect(filterTasks([tasks[0]], 'pending')).toEqual([])
  })
})
