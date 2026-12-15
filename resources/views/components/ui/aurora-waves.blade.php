@props(['variant' => 'edge'])

@if ($variant === 'banner')
    <svg {{ $attributes->class(['aurora-waves', 'aurora-waves-banner']) }} viewBox="0 0 1400 164" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M-24 66C150 38 250 45 374 101S496 170 616 132 819 66 957 113 1175 190 1308 138 1390 98 1424 94V180H-24Z"/>
        <path d="M-24 116C115 80 267 56 407 112S552 160 674 116 832 81 975 133 1135 180 1262 128 1369 91 1424 97V180H-24Z"/>
        <path d="M386-14C535-18 546 73 685 91S906 38 1014 97 1160 124 1292 42 1380 8 1424 15V-14Z"/>
    </svg>
@else
    <svg {{ $attributes->class(['aurora-waves', 'aurora-waves-edge']) }} viewBox="0 0 320 112" preserveAspectRatio="none" aria-hidden="true" focusable="false">
        <path d="M-12 85C55 81 93 103 145 75S236 14 331 5V125H-12Z"/>
        <path d="M-12 68C37 50 60 76 122 88S229 46 331 43V125H-12Z"/>
        <path d="M-12 103C50 108 76 75 141 76S261 104 331 83V125H-12Z"/>
    </svg>
@endif
