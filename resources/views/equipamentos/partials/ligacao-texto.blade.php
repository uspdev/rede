{{-- Ligação física do equipamento em texto (página do equipamento e formulário do administrador de rede) --}}
@php
    $porta = $equipamento->exists ? $equipamento->portaSwitch() : ['switch' => null, 'porta' => null, 'via' => null];
    $pp = $equipamento->patchPanel;
    $sala = $pp ? \App\Models\PatchPanelSala::with('sala')->where('patch_panel_id', $pp->id)->where('porta', $equipamento->porta_patch_panel)->first()?->sala : null;
    $rotuloRack = fn ($rack) => collect([$rack?->predio?->nome, $rack?->telecomRoom?->nome, $rack ? 'rack ' . $rack->nome : null])->filter()->join(' · ');
    $admin = Gate::allows('admin');
@endphp
@if(!$pp && !$porta['switch'])
    <span class="text-muted">Sem ligação física registrada.</span>
@else
    <span class="d-inline-flex flex-wrap align-items-center" style="gap: .35rem;">
        @if($pp)
            <i class="fas fa-plug text-muted"></i>
            @if($admin)<a href="{{ route('patch-panels.show', ['patchPanel' => $pp]) }}" title="Patch panel {{ $pp->nome }}, porta {{ $equipamento->porta_patch_panel }}"><strong>{{ $pp->rotuloPorta((int) $equipamento->porta_patch_panel) }}</strong></a>@else<strong>{{ $pp->rotuloPorta((int) $equipamento->porta_patch_panel) }}</strong>@endif
            @if($sala)<span class="badge badge-light border">{{ $sala->nome }}</span>@endif
            <small class="text-muted">(patch panel {{ $pp->nome }} · {{ $rotuloRack($pp->rack) }})</small>
            <i class="fas fa-arrow-right text-muted"></i>
        @endif
        @if($porta['switch'])
            <i class="fas fa-network-wired text-muted"></i>
            @if($admin)<a href="{{ route('switches.show', ['switch' => $porta['switch']]) }}">{{ $porta['switch']->hostname }}</a>@else<strong>{{ $porta['switch']->hostname }}</strong>@endif
            porta <strong>{{ $porta['porta'] }}</strong>
            <small class="text-muted">{{ $porta['via'] === 'patch_panel' ? '(pelo patch cord)' : '(direto no switch)' }}</small>
        @elseif($pp)
            <span class="text-muted">sem patch cord para switch</span>
        @endif
    </span>
@endif
