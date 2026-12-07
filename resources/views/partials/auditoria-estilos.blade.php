{{-- Estilos do histórico/log. Incluir uma vez por página. --}}
@once
<style>
    .aud-lista { position: relative; }
    .aud-dia { font-size: .75rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #6c757d;
               margin: 1.25rem 0 .5rem; display: flex; align-items: center; gap: .75rem; }
    .aud-dia::after { content: ''; flex: 1; border-top: 1px solid #e3e6ea; }
    .aud-dia:first-child { margin-top: 0; }
    .aud-item { display: flex; gap: .85rem; padding: .7rem .85rem; border: 1px solid #e9ecef; border-left: 4px solid #adb5bd;
                border-radius: .5rem; background: #fff; margin-bottom: .5rem; transition: box-shadow .15s; }
    .aud-item:hover { box-shadow: 0 2px 10px rgba(0,0,0,.06); }
    .aud-item.aud-created { border-left-color: #2f9e44; }
    .aud-item.aud-updated { border-left-color: #1c7ed6; }
    .aud-item.aud-deleted { border-left-color: #e03131; background: #fffafa; }
    .aud-avatar { flex: 0 0 36px; height: 36px; border-radius: 50%; color: #fff; font-weight: 700; font-size: .8rem;
                  display: flex; align-items: center; justify-content: center; letter-spacing: .02em; }
    .aud-corpo { flex: 1; min-width: 0; }
    .aud-cab { display: flex; flex-wrap: wrap; align-items: baseline; gap: .35rem .45rem; line-height: 1.35; }
    .aud-quem { font-weight: 600; color: #212529; }
    .aud-acao { font-size: .72rem; font-weight: 700; padding: .12rem .45rem; border-radius: 999px; text-transform: uppercase; letter-spacing: .03em; }
    .aud-acao-created { background: #ebfbee; color: #2b8a3e; }
    .aud-acao-updated { background: #e7f5ff; color: #1864ab; }
    .aud-acao-deleted { background: #fff5f5; color: #c92a2a; }
    .aud-acao-restored { background: #e3fafc; color: #0b7285; }
    .aud-tipo { font-size: .78rem; color: #495057; background: #f1f3f5; border-radius: .3rem; padding: .08rem .4rem; white-space: nowrap; }
    .aud-tipo i { color: #868e96; margin-right: .15rem; }
    .aud-registro { font-weight: 600; word-break: break-word; }
    .aud-registro.aud-excluido { color: #868e96; text-decoration: line-through; font-weight: 500; }
    .aud-hora { margin-left: auto; font-size: .78rem; color: #868e96; white-space: nowrap; }
    .aud-mudancas { width: auto; max-width: 100%; margin-top: .45rem; font-size: .84rem; border-collapse: separate; border-spacing: 0 2px; }
    .aud-mudancas td { padding: .18rem .45rem; vertical-align: top; }
    .aud-mudancas td.aud-campo { min-width: 170px; color: #6c757d; white-space: nowrap; padding-left: 0; }
    .aud-mudancas td.aud-seta { width: 18px; color: #adb5bd; text-align: center; padding: .18rem 0; }
    .aud-antes { background: #fff0f0; color: #a61e1e; border-radius: .25rem; text-decoration: line-through; text-decoration-color: rgba(166,30,30,.35); }
    .aud-depois { background: #edfbf0; color: #1f6f32; border-radius: .25rem; }
    .aud-deleted .aud-antes { text-decoration: none; }
    .aud-neutro { background: #f8f9fa; border-radius: .25rem; }
    .aud-vazio { color: #adb5bd; font-style: italic; }
    .aud-cor { display: inline-block; width: .9em; height: .9em; border-radius: .2rem; border: 1px solid rgba(0,0,0,.15); vertical-align: -.1em; margin-right: .3em; }
    .aud-longo summary { cursor: pointer; }
    .aud-longo pre { white-space: pre-wrap; word-break: break-all; font-size: .75rem; margin: .3rem 0 0; max-height: 220px; overflow: auto; }
    .aud-mais > summary { font-size: .8rem; color: #1c7ed6; cursor: pointer; margin-top: .2rem; list-style: none; }
    .aud-mais > summary::-webkit-details-marker { display: none; }
    .aud-sem-detalhe { font-size: .8rem; color: #868e96; margin-top: .25rem; }
    @media (max-width: 640px) { .aud-mudancas td.aud-campo { width: auto; white-space: normal; } .aud-hora { margin-left: 0; } }
</style>
@endonce
