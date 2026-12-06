export function filterTasks(tasks, status) {
  if (status === 'completed') {
    return tasks.filter((task) => task.is_completed)
  }

  if (status === 'pending') {
    return tasks.filter((task) => !task.is_completed)
  }

  return tasks
}
