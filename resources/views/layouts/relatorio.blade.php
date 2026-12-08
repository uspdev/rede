<!DOCTYPE html>
<html lang="pt-BR">
{{--
    Relatório para imprimir / salvar em PDF (A4). As páginas que estendem este layout
    preenchem @section('folhas') com <div class="folha">…</div> (uma por página impressa).
    Variáveis: $titulo, $voltar = ['url' => …, 'texto' => …]
--}}
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $titulo }}</title>
    <style id="estilo-pagina">@page { size: A4 portrait; margin: 12mm 11mm; }</style>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: "Helvetica Neue", Arial, Helvetica, sans-serif; font-size: 9pt; color: #1f2937; background: #e5e7eb;
               -webkit-print-color-adjust: exact; print-color-adjust: exact; }

        .controles { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 14px; align-items: center;
                     padding: 10px 16px; background: #111827; color: #fff; font-size: 13px; }
        .controles button { background: #2563eb; color: #fff; border: 0; padding: 7px 14px; border-radius: 4px; font-weight: bold; cursor: pointer; font-size: 13px; }
        .controles a { color: #cbd5e1; }
        .controles label { display: inline-flex; gap: 6px; align-items: center; cursor: pointer; }

        .folha { width: 210mm; min-height: 297mm; margin: 16px auto; padding: 12mm 11mm; background: #fff; box-shadow: 0 2px 10px rgba(0,0,0,.15); }
        .folha + .folha { break-before: page; }

        /* cabeçalho de relatório */
        .rel-cabecalho { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px;
                         padding-bottom: 6px; margin-bottom: 4px; border-bottom: 2.5px solid #0b3d91; }
        .rel-cabecalho .tipo { font-size: 7.5pt; letter-spacing: .12em; text-transform: uppercase; color: #0b3d91; font-weight: bold; }
        .rel-cabecalho h1 { font-size: 16pt; margin: 1px 0 0; font-weight: 700; color: #111827; }
        .rel-cabecalho .local { color: #4b5563; margin-top: 2px; }
        .rel-cabecalho .meta { text-align: right; color: #6b7280; font-size: 8pt; white-space: nowrap; line-height: 1.5; }

        .rel-resumo { display: flex; flex-wrap: wrap; gap: 0; margin: 8px 0 12px; border: 1px solid #e5e7eb; border-radius: 4px; }
        .rel-resumo div { flex: 1; min-width: 28mm; padding: 4px 10px; border-right: 1px solid #e5e7eb; }
        .rel-resumo div:last-child { border-right: 0; }
        .rel-resumo strong { display: block; font-size: 13pt; color: #111827; }
        .rel-resumo span { color: #6b7280; font-size: 7.5pt; text-transform: uppercase; letter-spacing: .05em; }

        h2 { font-size: 10.5pt; margin: 14px 0 4px; padding: 0 0 2px; color: #0b3d91; border-bottom: 1px solid #c7d2fe; break-after: avoid; }
        h2 small { font-weight: normal; color: #6b7280; font-size: 8.5pt; }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; } /* repete o cabeçalho em cada página */
        th, td { padding: 2.5px 5px; vertical-align: middle; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; border-bottom: 1px solid #e5e7eb; }
        th { font-size: 7pt; text-transform: uppercase; letter-spacing: .04em; color: #4b5563; text-align: left; white-space: normal;
             line-height: 1.15; vertical-align: bottom; border-bottom: 1.5px solid #9ca3af; background: #f9fafb; }
        tbody tr:nth-child(even) td { background: #fafafa; }
        tr { break-inside: avoid; }
        td.num, th.num { text-align: center; }
        td.num { font-weight: bold; color: #111827; }
        td.ok { text-align: center; }
        td.ok i { display: inline-block; width: 9px; height: 9px; border: 1px solid #9ca3af; border-radius: 2px; }
        td.obs { color: #6b7280; font-size: 8pt; border-left: 1px dotted #d1d5db; }
        tr.livre td { color: #9ca3af; }
        tr.grupo td { background: #eef2ff !important; color: #1e3a8a; font-weight: bold; font-size: 9pt; padding-top: 4px; border-bottom: 1px solid #c7d2fe; }
        tr.grupo td small { font-weight: normal; color: #6b7280; }
        .sw { display: inline-block; width: 9px; height: 9px; border-radius: 2px; border: 1px solid rgba(0,0,0,.3); margin-right: 4px; vertical-align: -1px; }
        .vazio { color: #9ca3af; }
        tr.em-branco td { height: 7mm; }
        td.anotar { border-bottom: 1px solid #6b7280 !important; background: #fff !important; }
        .rodape-nota { margin-top: 10px; color: #9ca3af; font-size: 7.5pt; }

        body.sem-livres tr.livre { display: none; }

        @media print {
            body { background: #fff; }
            .controles { display: none; }
            .folha { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="controles">
        <button type="button" onclick="window.print()">🖨 Imprimir / Salvar PDF</button>
        @yield('controles')
        <label><input type="checkbox" id="opt-paisagem"> Paisagem</label>
        <span style="opacity:.75;">Na janela de impressão, escolha "Salvar como PDF" para gerar o arquivo.</span>
        <a href="{{ $voltar['url'] }}" style="margin-left:auto;">{{ $voltar['texto'] }}</a>
    </div>

    @yield('folhas')

    <script>
        (function () {
            const livres = document.getElementById('opt-livres');
            if (livres) livres.addEventListener('change', () => document.body.classList.toggle('sem-livres', !livres.checked));
            const paisagem = document.getElementById('opt-paisagem');
            paisagem.addEventListener('change', () => {
                document.getElementById('estilo-pagina').textContent =
                    `@page { size: A4 ${paisagem.checked ? 'landscape' : 'portrait'}; margin: 12mm 11mm; }`;
                document.querySelectorAll('.folha').forEach(f => f.style.width = paisagem.checked ? '297mm' : '');
            });
        })();
    </script>
</body>
</html>
