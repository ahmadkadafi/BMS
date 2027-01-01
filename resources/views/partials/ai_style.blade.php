{{-- Gaya bersama halaman AI prediction dan tabulasi --}}
<style>
    .ai-card {
        border: 0;
        border-radius: 16px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
    }
    .ai-head {
        background: linear-gradient(90deg, #f8fbff, #edf6ff);
        border-bottom: 1px solid #deebf8;
    }
    .ai-compact .card-body {
        padding: 12px 16px;
    }
    .ai-compact .card-header {
        padding: 8px 16px;
    }
    .ai-compact .card.h-100 {
        margin-bottom: 0;
    }
    /* Template memakai huruf kapital untuk th, sehingga mΩ terbaca MΩ */
    .ai-compact .table > thead > tr > th {
        text-transform: none;
    }
    .ai-compact .table td:first-child {
        white-space: nowrap;
    }
    .ai-compact .alert {
        padding: 8px 14px;
        margin-bottom: 12px;
    }
    .ai-compact .table > thead > tr > th,
    .ai-compact .table > tbody > tr > td {
        height: auto;
        padding: 5px 8px !important;
        font-size: 12px;
        letter-spacing: 0;
    }
</style>
