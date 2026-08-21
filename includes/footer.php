    </main>

    <!-- Kaki halaman -->
    <footer class="shrink-0 border-t border-border px-4 py-3 text-[0.6875rem] text-muted-foreground lg:px-6 no-print">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <span><?= e(POS_NAMA_TOKO) ?></span>
        <span><?= e(tanggal_id(date('Y-m-d'), true)) ?></span>
      </div>
    </footer>

  </div>
</div>

<script src="<?= e(base_url('assets/vendor/datatables/jquery.min.js')) ?>"></script>
<?php if (!empty($pakai_datatables)): ?>
<script src="<?= e(base_url('assets/vendor/datatables/datatables.min.js')) ?>"></script>
<?php endif; ?>
<?php if (!empty($pakai_chartjs)): ?>
<script src="<?= e(base_url('assets/vendor/chartjs/chart.umd.min.js')) ?>"></script>
<?php endif; ?>

<script>
(function () {
  'use strict';

  // --- Sidebar untuk layar kecil ---
  var sidebar = document.getElementById('sidebar');
  var overlay = document.getElementById('sidebar-overlay');
  var toggle  = document.getElementById('sidebar-toggle');

  function bukaSidebar() {
    sidebar.classList.remove('-translate-x-full');
    overlay.classList.remove('hidden');
  }
  function tutupSidebar() {
    sidebar.classList.add('-translate-x-full');
    overlay.classList.add('hidden');
  }
  if (toggle)  { toggle.addEventListener('click', bukaSidebar); }
  if (overlay) { overlay.addEventListener('click', tutupSidebar); }
  document.addEventListener('keydown', function (ev) {
    if (ev.key === 'Escape') { tutupSidebar(); }
  });

  // --- Tema terang/gelap, disimpan di localStorage ---
  var tombolTema = document.getElementById('tema-toggle');
  if (tombolTema) {
    tombolTema.addEventListener('click', function () {
      var gelap = document.documentElement.classList.toggle('dark');
      try { localStorage.setItem('pos-tema', gelap ? 'dark' : 'light'); } catch (e) {}
    });
  }

  // --- DataTables dengan teks Indonesia ---
  if (window.jQuery && jQuery.fn && jQuery.fn.DataTable) {
    jQuery('table[data-datatable]').each(function () {
      jQuery(this).DataTable({
        pageLength: 10,
        lengthMenu: [10, 25, 50, 100],
        order: [],
        language: {
          search: 'Cari:',
          searchPlaceholder: 'kata kunci…',
          lengthMenu: 'Tampil _MENU_ baris',
          info: 'Baris _START_–_END_ dari _TOTAL_',
          infoEmpty: 'Tidak ada data',
          infoFiltered: '(disaring dari _MAX_ baris)',
          zeroRecords: 'Tidak ada data yang cocok',
          emptyTable: 'Belum ada data',
          paginate: { first: 'Awal', previous: 'Sebelumnya', next: 'Berikutnya', last: 'Akhir' }
        }
      });
    });
  }

  // --- Konfirmasi sebelum aksi yang menghapus ---
  document.querySelectorAll('form[data-konfirmasi]').forEach(function (form) {
    form.addEventListener('submit', function (ev) {
      if (!window.confirm(form.getAttribute('data-konfirmasi'))) {
        ev.preventDefault();
      }
    });
  });

  // --- Fokus otomatis ke field bertanda data-autofokus ---
  var fokus = document.querySelector('[data-autofokus]');
  if (fokus) { fokus.focus(); }
})();
</script>
</body>
</html>
