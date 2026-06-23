<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
ensure_logged_in();

$pageTitle = 'Reportes';
$currentPage = 'reportes';
require __DIR__ . '/includes/layout/header.php';
?>
<div class="glass-card">
    <h5>Exportar reportes</h5>
    <p class="text-muted">Filtros diario, semanal, mensual, anual y personalizado se pueden aplicar sobre cada módulo según el rango requerido.</p>
    <div class="d-flex gap-2 flex-wrap mb-3">
        <a class="btn btn-accent" href="export_excel.php?type=all">Exportar Excel</a>
        <a class="btn btn-outline-light" href="export_pdf.php?type=all" target="_blank">Exportar PDF</a>
    </div>
    <div class="empty-state">Los reportes consolidados se generan desde los datos de ingresos, gastos, ahorros, deudas y préstamos.</div>
</div>
<?php require __DIR__ . '/includes/layout/footer.php'; ?>
