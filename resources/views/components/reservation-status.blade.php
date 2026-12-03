@props(['statut'])
@php
    $status = strtoupper($statut ?? '');
    $status = ['VALIDEE' => 'CONFIRMEE', 'LIVREE' => 'RETIREE', 'REFUSEE' => 'ANNULEE'][$status] ?? $status;
    [$label, $style] = match ($status) {
        'EN_ATTENTE' => ['En attente', 'text-bg-warning'],
        'CONFIRMEE' => ['Confirmée', 'text-bg-primary'],
        'PRETE' => ['Prête à retirer', 'text-bg-success'],
        'RETIREE' => ['Retirée', 'text-bg-success'],
        'ANNULEE' => ['Annulée', 'text-bg-danger'],
        'EXPIREE' => ['Expirée', 'text-bg-secondary'],
        default => ['Statut inconnu', 'text-bg-secondary'],
    };
@endphp
<span {{ $attributes->class(['badge rounded-pill', $style]) }}>{{ $label }}</span>
