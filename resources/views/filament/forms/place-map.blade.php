{{-- Carte d'un lieu (admin) : repère déplaçable, lié aux champs latitude et longitude voisins (resources/js/admin/place-map.js). --}}
@php
    // Les champs latitude et longitude sont au même niveau que ce champ, quel que soit le formulaire (page, fenêtre).
    $base = \Illuminate\Support\Str::beforeLast($getStatePath(), '.');
@endphp
<div
    x-data="abPlaceMap({
        lat: $wire.$entangle('{{ $base }}.latitude'),
        lng: $wire.$entangle('{{ $base }}.longitude'),
    })"
>
    <div wire:ignore x-ref="map" style="height: 320px; border-radius: 12px; overflow: hidden; background: #E8E4D8"></div>
</div>
