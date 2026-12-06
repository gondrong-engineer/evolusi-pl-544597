<template>
  <div class="app-shell">
    <header class="site-header">
      <RouterLink
        class="brand"
        to="/"
      >
        Ruang Tugas
      </RouterLink>
      <nav aria-label="Navigasi utama">
        <RouterLink
          to="/"
          exact-active-class="active"
        >
          Beranda
        </RouterLink>
        <RouterLink
          to="/tugas"
          active-class="active"
        >
          Daftar tugas
        </RouterLink>
      </nav>
    </header>
    <main id="main-content">
      <RouterView />
    </main>
  </div>
</template>
